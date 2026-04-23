<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class BusinessWeeklyOff extends Model
{

    protected $fillable = ['business_id', 'day_of_week'];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
