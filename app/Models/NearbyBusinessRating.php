<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessRating extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_ratings';

    protected $fillable = [
        'business_id',
        'user_id',
        'rating_value'
    ];

    protected $casts = [
        'rating_value' => 'integer'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}