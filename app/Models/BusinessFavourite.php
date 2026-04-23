<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class BusinessFavourite extends Model
{
    use HidesDeactivatedUserData;
    protected $fillable = [
        'business_id',
        'user_id',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
