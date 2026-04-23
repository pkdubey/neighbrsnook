<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class Comment extends Model
{
    use HidesDeactivatedUserData;

    protected $fillable = [
        'post_id',
        'user_id',
        'parent_id',
        'message'
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id')
          ->orderBy('created_at', 'desc');;
    }

    public function children()
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function likes()
{
    return $this->hasMany(CommentLike::class);
}

}
