<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SponsorPostClick extends Model
{
    protected $fillable = ['sponsor_post_id', 'user_id', 'clicked_at'];

    public function sponsorPost()
    {
        return $this->belongsTo(SponsorPost::class);
    }
}
