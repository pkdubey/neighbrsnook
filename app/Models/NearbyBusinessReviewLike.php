<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NearbyBusinessReviewLike extends Model
{
    protected $table = 'nearby_business_review_likes';

    protected $fillable = ['review_id', 'user_id'];

    public function review()
    {
        return $this->belongsTo(NearbyBusinessReview::class, 'review_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
