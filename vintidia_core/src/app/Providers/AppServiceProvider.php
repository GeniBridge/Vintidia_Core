<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Modules;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Every plugin found in modules/ gets its provider registered; the core shows only plugins that are on. */
    public function register(): void
    {
        $this->app->singleton(Modules::class);
        foreach ($this->app->make(Modules::class)->all() as $m) {
            if (class_exists($m->provider)) $this->app->register((new ($m->provider)($this->app))->setManifest($m));
        }
    }

    public function boot(): void
    {
        // admin permissions look like "items.edit"; they come from the user's roles
        Gate::before(fn (User $user, string $ability) => str_contains($ability, '.') ? $user->allows($ability) : null);
    }
}
