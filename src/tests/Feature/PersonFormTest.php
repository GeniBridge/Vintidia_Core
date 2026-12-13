<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Countries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Users → Add/Edit and Your account: first/last name, phone and WhatsApp with country, address, one role. */
class PersonFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function admin(): User
    {
        $u = User::create(['name' => 'Ada Admin', 'first_name' => 'Ada', 'last_name' => 'Admin', 'email' => 'ada@example.com', 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync([Role::where('is_super', true)->value('id')]);
        return $u->fresh();
    }

    private function role(string $name): int { return Role::where('name', $name)->value('id'); }

    private function base(array $x = []): array
    {
        return $x + ['first_name' => 'Maria', 'last_name' => 'Rossi', 'email' => 'maria@example.com', 'password' => 'long-password-2', 'is_active' => 1, 'role' => $this->role('Viewer')];
    }

    public function test_phone_whatsapp_and_address_are_saved(): void
    {
        $this->actingAs($this->admin());
        $this->post('/users', $this->base([
            'phone_country' => 'IT', 'phone' => '333 123 4567', 'whatsapp_country' => 'EG', 'whatsapp' => '010 1234 5678',
            'country' => 'IT', 'region' => 'Lombardia', 'city' => 'Milano', 'postal_code' => '20121', 'address_line1' => 'Via Roma 1', 'address_line2' => '',
        ]))->assertRedirect('/users')->assertSessionHasNoErrors();
        $u = User::firstWhere('email', 'maria@example.com');
        $this->assertSame('Maria Rossi', $u->name);
        $this->assertSame(['+393331234567', 'IT', '+201012345678', 'EG'], [$u->phone, $u->phone_country, $u->whatsapp, $u->whatsapp_country]);
        $this->assertSame(['IT', 'Lombardia', 'Milano', '20121', 'Via Roma 1', null], [$u->country, $u->region, $u->city, $u->postal_code, $u->address_line1, $u->address_line2]);
        // the form shows the number as people write it in its country
        $this->get("/users/{$u->id}")->assertOk()->assertSee('value="333 123 4567"', false)->assertSee('<option value="IT" selected>', false);
    }

    public function test_wrong_numbers_and_countries_are_refused(): void
    {
        $this->actingAs($this->admin());
        $this->post('/users', $this->base(['phone_country' => 'IT', 'phone' => '12']))->assertSessionHasErrors('phone');
        $this->post('/users', $this->base(['phone' => '333 123 4567']))->assertSessionHasErrors('phone_country');
        $this->post('/users', $this->base(['phone' => 'call me']))->assertSessionHasErrors('phone');
        $this->post('/users', $this->base(['country' => 'XX']))->assertSessionHasErrors('country');
        $this->post('/users', $this->base(['first_name' => '']))->assertSessionHasErrors('first_name');
        $this->assertNull(User::firstWhere('email', 'maria@example.com'));
        // a number typed with its + code needs no country
        $this->post('/users', $this->base(['phone' => '+44 20 7946 0958']))->assertSessionHasNoErrors();
        $this->assertSame(['+442079460958', 'GB'], [User::firstWhere('email', 'maria@example.com')->phone, User::firstWhere('email', 'maria@example.com')->phone_country]);
    }

    public function test_one_role_per_person(): void
    {
        $this->actingAs($this->admin());
        $this->post('/users', $this->base(['role' => null]))->assertSessionHasErrors('role');
        $this->post('/users', $this->base())->assertSessionHasNoErrors();
        $u = User::firstWhere('email', 'maria@example.com');
        $this->assertSame(['Viewer'], $u->roles->pluck('name')->all());
        // someone saved earlier with two roles keeps only the chosen one
        $u->roles()->sync([$this->role('Viewer'), $this->role('Manager')]);
        $this->put("/users/{$u->id}", $this->base(['password' => '', 'role' => $this->role('Manager')]))->assertSessionHasNoErrors();
        $this->assertSame(['Manager'], $u->fresh()->roles->pluck('name')->all());
        $html = $this->get("/users/{$u->id}")->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'type="radio" name="role"'));
        $this->assertStringNotContainsString('name="roles[]"', $html);
    }

    public function test_your_account_has_the_same_fields(): void
    {
        $me = $this->admin();
        $this->actingAs($me)->get('/account')->assertOk()->assertSee('name="first_name"', false)->assertSee('name="whatsapp_country"', false)->assertSee('Same as phone');
        $this->put('/account', ['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => $me->email, 'current_password' => 'long-password-1', 'phone_country' => 'IT', 'phone' => '06 1234 5678'])->assertSessionHasNoErrors();
        $me->refresh();
        $this->assertSame(['Ada Lovelace', '+390612345678'], [$me->name, $me->phone]);
    }

    public function test_country_names_follow_the_language(): void
    {
        $this->assertSame('Italy', Countries::name('IT', 'en'));
        $this->assertSame('إيطاليا', Countries::name('IT', 'ar'));
        $this->assertSame('Italia', Countries::name('IT', 'it'));
        $this->assertSame('+20', Countries::all('en')['EG']['dial']);
        $this->assertGreaterThan(200, count(Countries::all('en')));
    }
}
