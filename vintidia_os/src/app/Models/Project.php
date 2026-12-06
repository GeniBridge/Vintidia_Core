<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    public const STATUS = ['planned' => 'Planned', 'building' => 'In development', 'live' => 'Live', 'paused' => 'Paused'];

    protected $guarded = [];

    public function countries() { return $this->hasMany(ProjectCountry::class); }
}
