<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Country profile. The one marked is_default holds the values every other country can fall back to. */
class Country extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['name' => 'json:unicode', 'languages' => 'array', 'taxes' => 'json:unicode', 'payments' => 'json:unicode', 'company' => 'json:unicode', 'is_default' => 'boolean', 'is_active' => 'boolean', 'taxes_inherit' => 'boolean', 'payments_inherit' => 'boolean', 'company_inherit' => 'boolean'];
    }

    public static function fallback(): ?self { return static::where('is_default', true)->first(); }

    public function projects() { return $this->hasMany(ProjectCountry::class); }
}
