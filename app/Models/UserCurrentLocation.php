<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserCurrentLocation extends Model
{
    use HasFactory;

    protected $table = 'user_current_locations';

    protected $fillable = [
        'user_id',
        'latitude',
        'longitude',
        'address',
        'area',
        'city_id',
        'state_id',
        'country_id',
        'pincode',
    ];

    // Relations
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
}
