<?php

namespace Modules\Bookings;

use App\Modules\ModuleServiceProvider;
use Modules\Bookings\Models\Booking;

class BookingsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->routes(__DIR__.'/routes.php');
        $this->views(__DIR__.'/resources/views');
        $this->translations(__DIR__.'/lang');

        $this->permissions('Workspace', [
            'Bookings' => ['bookings.view' => 'View', 'bookings.edit' => 'Edit', 'bookings.create' => 'Add', 'bookings.delete' => 'Delete'],
        ]);
        $this->roleDefaults([
            'Manager' => ['bookings.view', 'bookings.edit', 'bookings.create', 'bookings.delete'],
            'Viewer' => ['bookings.view'],
        ]);

        $this->menu('own', 'All bookings', '/bookings', 'calendar', 'bookings.view', 10);
        $this->menu('own', 'New booking', '/bookings/new', 'plus', 'bookings.create', 20);
        $this->action('New booking', '/bookings/new', 'plus', 'bookings.create');

        $this->kpi('Bookings', 'calendar', '/bookings', 'bookings.view', fn () => [
            Booking::count(),
            Booking::where('created_at', '>=', now()->subDays(30))->count(),
            '',
        ], 20);

        $this->search('Bookings', 'calendar', 'bookings.view', fn (string $like) => Booking::where('customer', 'like', $like)
            ->take(12)->get()
            ->map(fn ($b) => ['title' => $b->customer, 'sub' => $b->day->format('Y-m-d'), 'url' => "/bookings/{$b->id}"]));
    }
}
