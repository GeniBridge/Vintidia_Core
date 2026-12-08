<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        app(Manager::class)->install('projects');
    }

    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->flushSession();
        return parent::actingAs($user, $guard);
    }

    private function user(string $role = 'Super admin'): User
    {
        static $n = 0;
        $u = User::create(['name' => 'D'.++$n, 'email' => "d$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::where('name', $role)->pluck('id'));
        return $u->fresh();
    }

    /** Card ids in page order, per column. */
    private function cards(): array
    {
        $html = $this->get('/')->assertOk()->getContent();
        $out = [];
        foreach (['main', 'side'] as $col) {
            $part = substr($html, strpos($html, 'data-col="'.$col.'"'));
            if ($col === 'main') $part = substr($part, 0, strpos($part, 'data-col="side"'));
            preg_match_all('/data-card="([^"]+)"/', $part, $ids);
            $out[$col] = $ids[1];
        }
        return $out;
    }

    public function test_default_layout_has_core_and_plugin_cards(): void
    {
        $this->actingAs($this->user());
        $this->assertSame(['main' => ['core.activity', 'projects::dashboard.recent'], 'side' => ['core.setup', 'projects::dashboard.portfolio', 'core.team']], $this->cards());
        $this->get('/')->assertDontSee('Recent activity');
    }

    public function test_each_person_moves_and_hides_their_own_cards(): void
    {
        $me = $this->user();
        $this->actingAs($me);
        $this->putJson('/dashboard/layout', ['main' => ['projects::dashboard.recent', 'core.team'], 'side' => ['projects::dashboard.portfolio', 'core.setup'], 'hidden' => ['core.activity']])->assertOk();
        $this->assertSame(['main' => ['projects::dashboard.recent', 'core.team'], 'side' => ['projects::dashboard.portfolio', 'core.setup']], $this->cards());
        $this->get('/')->assertSee('value="core.activity" data-show-card', false);

        // someone else still has the default
        $this->actingAs($this->user());
        $this->assertSame('core.activity', $this->cards()['main'][0]);

        // reset
        $this->actingAs($me);
        $this->delete('/dashboard/layout')->assertRedirect('/');
        $this->assertNull($me->fresh()->dashboard);
        $this->assertSame('core.activity', $this->cards()['main'][0]);
    }

    public function test_unknown_or_forbidden_cards_are_refused(): void
    {
        $this->actingAs($this->user());
        $this->putJson('/dashboard/layout', ['main' => ['nope'], 'side' => [], 'hidden' => []])->assertUnprocessable();
        Role::create(['name' => 'Projects only', 'permissions' => ['projects.view']]);
        $this->actingAs($this->user('Projects only'));
        $this->putJson('/dashboard/layout', ['main' => ['core.team'], 'side' => [], 'hidden' => []])->assertUnprocessable(); // no users.view
        $this->putJson('/dashboard/layout', ['main' => ['projects::dashboard.recent'], 'side' => ['core.setup'], 'hidden' => []])->assertOk();
    }

    public function test_a_card_added_later_appears_and_places_of_unseen_cards_are_kept(): void
    {
        $me = $this->user();
        $this->actingAs($me);
        $this->putJson('/dashboard/layout', ['main' => ['projects::dashboard.recent', 'core.activity'], 'side' => ['core.team', 'core.setup', 'projects::dashboard.portfolio'], 'hidden' => []])->assertOk();

        app(Manager::class)->disable('projects');
        $this->assertSame(['main' => ['core.activity'], 'side' => ['core.team', 'core.setup']], $this->cards());
        // saving while the plugin is off keeps where its cards were
        $this->putJson('/dashboard/layout', ['main' => ['core.activity'], 'side' => ['core.setup', 'core.team'], 'hidden' => []])->assertOk();

        app(Manager::class)->enable('projects');
        $this->assertSame(['main' => ['core.activity', 'projects::dashboard.recent'], 'side' => ['core.setup', 'core.team', 'projects::dashboard.portfolio']], $this->cards());

        // a card never placed goes to the end of its own column
        $me->forceFill(['dashboard' => ['main' => ['core.activity'], 'side' => ['core.team'], 'hidden' => []]])->save();
        $this->assertSame(['main' => ['core.activity', 'projects::dashboard.recent'], 'side' => ['core.team', 'core.setup', 'projects::dashboard.portfolio']], $this->cards());
    }
}
