<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;

class Country extends Model
{
    use HasFactory, ConvertsNullToEmpty;

    protected $fillable = [
        'name',
        'code',
        'status',
    ];

    public function states()
    {
        return $this->hasMany(State::class);
    }
    
    public function neighborhoods()
    {
        return $this->hasMany(Neighborhood::class);
    }
}
