<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Example model for the example module. */
class Project extends Model
{
    public const STATUS = ['planned' => 'Planned', 'building' => 'In development', 'live' => 'Live', 'paused' => 'Paused'];

    protected $guarded = [];
}
