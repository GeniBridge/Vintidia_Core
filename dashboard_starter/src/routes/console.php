<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

Artisan::command('admin:create {email} {--file=}', function (string $email) {
    $pw = Str::password(20, symbols: false);
    $user = User::updateOrCreate(['email' => $email], ['name' => 'Administrator', 'password' => $pw, 'is_active' => true]);
    $user->roles()->syncWithoutDetaching([Role::where('is_super', true)->value('id')]);
    file_put_contents($this->option('file'), $pw."\n");
    $this->info('Admin saved; password written to the file.');
})->purpose('Create or reset a super administrator');
