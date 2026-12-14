<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use App\Modules\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        app(Manager::class)->install('projects');
    }

    private function user(string $role): User
    {
        static $n = 0;
        $u = User::create(['name' => 'N'.++$n, 'email' => "n$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::where('name', $role)->pluck('id'));
        return $u->fresh();
    }

    /** label tree: plugin menus at the top, then Users, Tools, Settings */
    private function tree(User $u, string $path = ''): array
    {
        $flat = fn (array $items) => array_map(fn ($i) => $i['type'] === 'sub' ? [$i['label'] => array_column($i['links'], 'label')] : $i['label'], $items);
        $m = app(Modules::class)->menu($u, $path);
        return ['top' => $flat($m['top'])] + array_combine(array_column($m['groups'], 'label'), array_map(fn ($g) => $flat($g['items']), $m['groups']));
    }

    public function test_groups_and_plugin_sub_menu(): void
    {
        $this->assertSame([
            'top' => [['Projects' => ['All projects', 'New project']]],
            'Users' => ['Users', 'Roles & permissions'],
            'Tools' => ['Activity log', 'Plugins', 'Connected plugins', 'Connections'],
            'Settings' => ['General', 'Languages'],
        ], $this->tree($this->user('Super admin')));

        // only what the person may open; a plugin with one link left is a single item
        $this->assertSame(['top' => ['Projects'], 'Users' => ['Users'], 'Tools' => ['Activity log']], $this->tree($this->user('Viewer')));

        // a plugin that is off has no menu
        app(Manager::class)->disable('projects');
        $this->assertSame([], $this->tree($this->user('Super admin'))['top']);
    }

    public function test_active_link_and_page(): void
    {
        $m = app(Modules::class)->menu($this->user('Super admin'), 'projects/12');
        $this->assertTrue($m['top'][0]['active']);
        $this->assertSame([true, false], array_column($m['top'][0]['links'], 'active'));
        $m = app(Modules::class)->menu($this->user('Super admin'), 'projects/new');
        $this->assertSame([false, true], array_column($m['top'][0]['links'], 'active'));

        $this->actingAs($this->user('Super admin'));
        $html = $this->get('/projects/new')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#href="/projects/new"\s+aria-current="page"#', $html);
        $this->assertStringContainsString('data-group="sub-projects" aria-expanded="true"', $html);
    }

    public function test_error_pages_use_the_design(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found')->assertSee('vx-error', false)->assertSee('Back to the dashboard');
        $this->actingAs($this->user('Viewer'))->get('/users/new')->assertForbidden()->assertSee('You do not have access to this page');
        $this->withUnencryptedCookie('vx_lang', 'ar')->get('/no-such-page')->assertNotFound()->assertSee('الصفحة غير موجودة')->assertSee('dir="rtl"', false);
    }

    public function test_only_one_menu_is_open(): void
    {
        $this->actingAs($this->user('Super admin'));
        $open = fn (string $html) => preg_match_all('#vx-group-btn[^>]+aria-expanded="true"#', $html);

        // the menu holding the page is open, every other one is closed
        $html = $this->withUnencryptedCookie('vx_nav', 'users')->get('/projects/new')->getContent();
        $this->assertSame(1, $open($html));
        $this->assertStringContainsString('data-group="sub-projects" aria-expanded="true"', $html);
        $this->assertStringContainsString('data-group="users" aria-expanded="false"', $html);

        // on the dashboard every menu is closed, whatever was opened before
        $this->assertSame(0, $open($this->withUnencryptedCookie('vx_nav', 'tools')->get('/')->getContent()));
    }
}
