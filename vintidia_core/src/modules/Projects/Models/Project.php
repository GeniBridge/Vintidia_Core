<?php

namespace Modules\Projects\Models;

use Illuminate\Database\Eloquent\Model;

/** A product, site or service. Table: projects (this plugin only). */
class Project extends Model
{
    public const STATUS = ['planned' => 'Planned', 'building' => 'In development', 'live' => 'Live', 'paused' => 'Paused'];

    protected $guarded = [];
}
