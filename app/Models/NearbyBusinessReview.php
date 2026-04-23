<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessReview extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_reviews';

    protected $fillable = [
        'business_id',
        'user_id',
        'review',
        'rating_id'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rating()
    {
        return $this->hasOne(NearbyBusinessRating::class, 'business_id', 'business_id')
            ->where('user_id', $this->user_id);
    }

    public function images()
    {
        return $this->hasMany('App\Models\NearbyBusinessReviewImage', 'review_id')->orderBy('sort_order');
    }

    public function likes()
    {
        return $this->hasMany('App\Models\NearbyBusinessReviewLike', 'review_id');
    }

    public function businessReply()
    {
        return $this->hasOne('App\Models\NearbyBusinessReviewReply', 'review_id');
    }
}