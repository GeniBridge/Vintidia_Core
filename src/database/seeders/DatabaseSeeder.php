<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/** First values only. Never overwrites what is already saved. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! Setting::find('general')) Setting::put('general', ['name' => config('app.name'), 'website' => '']);
    }
}
