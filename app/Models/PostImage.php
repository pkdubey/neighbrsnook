<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class PostImage extends Model
{
    use HidesDeactivatedUserData;
    protected $fillable = [
        'post_id',
        'image_url',
        'image_size'
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
