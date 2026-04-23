<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyNeighborhood extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'neighborhood_id',
        'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id', 'id');
    }

        protected $casts = [
        'status' => 'boolean'
    ];   
    
}
