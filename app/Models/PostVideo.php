<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class PostVideo extends Model
{

    protected $fillable = [
        'post_id',
        'video_url',
        'video_size'
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
