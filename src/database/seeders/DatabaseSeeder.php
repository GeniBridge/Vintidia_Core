<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/** First values only. Never overwrites what is already saved. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! Setting::find('general')) Setting::put('general', ['name' => config('app.name'), 'website' => '']);
        // Developer mode: people who only write and test their own connected plugins (docs/APPS.md)
        if (config('core.dev') && ! Role::where('name', 'Developer')->exists()) Role::create(['name' => 'Developer', 'description' => 'Writes and tests connected plugins; sees only their own', 'permissions' => ['apps.develop', 'projects.view', 'projects.create', 'projects.edit']]);
    }
}
