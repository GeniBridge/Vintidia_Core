<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'email', 'password', 'is_active', 'must_change_password', 'last_login_at', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'must_change_password' => 'boolean', 'last_login_at' => 'datetime', 'notifications_seen_at' => 'datetime', 'dashboard' => 'array'];
    }

    public function roles() { return $this->belongsToMany(Role::class); }

    public function isSuper(): bool { return $this->roles->contains('is_super', true); }

    /** All permissions of all roles together. @return string[] */
    public function permissions(): array
    {
        return $this->isSuper() ? \App\Admin\Perms::all() : $this->roles->flatMap(fn ($r) => $r->permissions ?? [])->unique()->intersect(\App\Admin\Perms::all())->values()->all();
    }

    public function allows(string $permission): bool { return $this->is_active && ($this->isSuper() || in_array($permission, $this->permissions(), true)); }
}
