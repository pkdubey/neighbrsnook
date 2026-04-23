<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SponsorPostView extends Model
{
    protected $fillable = [
        'sponsor_post_id',
        'user_id',
        'view_count',
        'last_viewed_at',
    ];

    public function sponsorPost()
    {
        return $this->belongsTo(SponsorPost::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
