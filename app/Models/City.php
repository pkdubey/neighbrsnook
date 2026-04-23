<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;

class City extends Model
{
    use HasFactory, ConvertsNullToEmpty;
    protected $fillable = [
        'state_id',
        'name',
        'status',
    ];

    public function state()
    {
        return $this->belongsTo(State::class);
    }
    
    public function neighborhoods()
    {
        return $this->hasMany(Neighborhood::class);
    }
}
