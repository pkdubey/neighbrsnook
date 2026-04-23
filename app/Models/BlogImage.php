<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BlogImage extends Model
{
    use HasFactory;

    protected $table = 'blog_images';

    protected $fillable = [
        'post_id',
        'image_url'
    ];

    public function post()
    {
        return $this->belongsTo(BlogPost::class, 'post_id');
    }
}
