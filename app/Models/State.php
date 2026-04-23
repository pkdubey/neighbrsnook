<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;

class State extends Model
{
    use HasFactory, ConvertsNullToEmpty;

    protected $fillable = [
        'country_id',
        'name',
        'status',
    ];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function cities()
    {
        return $this->hasMany(City::class);
    }
    
    public function neighborhoods()
    {
        return $this->hasMany(Neighborhood::class);
    }
}
