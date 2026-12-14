<?php

namespace Modules\Rates\Tests;

use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Rates\Models\Rate;
use Tests\TestCase;

/** Uses practice mode, so no other system is needed. */
class RatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        app(Manager::class)->install('rates');
        $u = User::create(['name' => 'Dev', 'email' => 'dev@example.com', 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::where('is_super', true)->pluck('id'));
        $this->actingAs($u->fresh());
    }

    public function test_rates_are_read_and_kept(): void
    {
        $this->put('/connections/rates/open', ['mode' => 'practice', 'enabled' => 1])->assertSessionHasNoErrors();
        $this->post('/rates')->assertSessionHas('ok');
        $this->assertEquals(50, Rate::where('code', 'EGP')->value('rate'));
        $this->get('/rates')->assertOk()->assertSee('EGP');
    }

    public function test_an_event_changes_one_rate(): void
    {
        $this->put('/connections/rates/own', ['mode' => 'practice', 'enabled' => 1])->assertSessionHasNoErrors();
        $this->post('/connections/rates/own/event', ['body' => '{"code":"EGP","rate":51.25}'])->assertSessionHas('ok');
        $this->assertEquals(51.25, Rate::where('code', 'EGP')->value('rate'));
        $this->post('/connections/rates/own/event', ['body' => '{"code":"EGP"}'])->assertSessionHasErrors('event');
        $this->assertEquals(51.25, Rate::where('code', 'EGP')->value('rate'));
    }
}
