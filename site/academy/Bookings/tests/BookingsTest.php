<?php

namespace Modules\Bookings\Tests;

use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Bookings\Models\Booking;
use Tests\TestCase;

class BookingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        app(Manager::class)->install('bookings');
    }

    private function user(string $role): User
    {
        $u = User::create(['name' => $role, 'email' => uniqid().'@example.com', 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::where('name', $role)->pluck('id'));

        return $u->fresh();
    }

    public function test_add_and_change(): void
    {
        $this->actingAs($this->user('Super admin'));
        $this->post('/bookings', ['customer' => 'Mona', 'day' => '2027-01-10'])->assertRedirect('/bookings');
        $b = Booking::sole();
        $this->put("/bookings/{$b->id}", ['customer' => '', 'day' => 'x'])->assertSessionHasErrors(['customer', 'day']);
        $this->get('/bookings')->assertOk()->assertSee('Mona');
        $this->delete("/bookings/{$b->id}");
        $this->assertSame(0, Booking::count());
    }

    public function test_a_viewer_can_only_look(): void
    {
        $this->actingAs($this->user('Viewer'));
        $this->get('/bookings')->assertOk();
        $this->get('/bookings/new')->assertForbidden();
        $this->post('/bookings', ['customer' => 'Mona', 'day' => '2027-01-10'])->assertForbidden();
    }
}
