<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BlogPostMeta extends Model
{
    use HasFactory;

    protected $table = 'blog_post_meta';

    protected $fillable = [
        'post_id',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'og_title',
        'og_description',
        'twitter_title',
        'twitter_description',
        'meta_keywords',
        'meta_description'
    ];

    public function post()
    {
        return $this->belongsTo(BlogPost::class, 'post_id');
    }
}
