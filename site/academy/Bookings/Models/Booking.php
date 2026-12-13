<?php

namespace Modules\Bookings\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $guarded = [];

    protected $casts = ['day' => 'date'];
}
