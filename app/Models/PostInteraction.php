<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class PostInteraction extends Model
{
        use HidesDeactivatedUserData;
    protected $fillable = [
        'user_id',
        'post_id',
        'like_status',
        'emoji_unicode'
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
