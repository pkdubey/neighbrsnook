<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserNeighborhoodRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'address',
        'nbd_address',
        'area',
        'city_id',
        'state_id',
        'country_id',
        'pincode',
        'reachout',
        'autosearch',
        'remarks',
        'latitude',
        'longitude'
    ];

    protected $casts = [
        'reachout' => 'boolean',
        'autosearch' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function reachoutStatus()
    {
        return $this->hasOne(UserNeighborhoodReachoutStatus::class, 'user_neighborhood_request_id');
    }
}
