<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NearbyBusinessReviewImage extends Model
{
    protected $table = 'nearby_business_review_images';

    protected $fillable = ['review_id', 'image_path', 'sort_order'];

    public function review()
    {
        return $this->belongsTo(NearbyBusinessReview::class, 'review_id');
    }
}
