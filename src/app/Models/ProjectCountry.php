<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectCountry extends Model
{
    protected $guarded = [];

    protected function casts(): array { return ['taxes' => 'json:unicode', 'payments' => 'json:unicode', 'company' => 'json:unicode', 'is_active' => 'boolean', 'taxes_inherit' => 'boolean', 'payments_inherit' => 'boolean', 'company_inherit' => 'boolean']; }

    public function project() { return $this->belongsTo(Project::class); }

    public function country() { return $this->belongsTo(Country::class); }
}
