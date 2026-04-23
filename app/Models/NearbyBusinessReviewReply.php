<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NearbyBusinessReviewReply extends Model
{
    protected $table = 'nearby_business_review_replies';

    protected $fillable = ['review_id', 'business_id', 'replied_by', 'reply'];

    public function review()
    {
        return $this->belongsTo(NearbyBusinessReview::class, 'review_id');
    }

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function repliedBy()
    {
        return $this->belongsTo(User::class, 'replied_by');
    }
}
