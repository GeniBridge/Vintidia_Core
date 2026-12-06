<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // admin permissions look like "items.edit"; they come from the user's roles
        Gate::before(fn (User $user, string $ability) => str_contains($ability, '.') ? $user->allows($ability) : null);
    }
}
