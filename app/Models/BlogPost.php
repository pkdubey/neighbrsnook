<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BlogPost extends Model
{
    use HasFactory;

    protected $table = 'blog_posts';

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'content',
        'excerpt',
        'status',
        'published_at',
        'updated_at',
        'created_at',
        'updated_laravel'
    ];

    public function author()
    {
        return $this->belongsTo(BlogAuthor::class, 'author_id');
    }

    
    public function categories()
    {
        return $this->belongsToMany(
            BlogCategory::class,
            'blog_post_categories',
            'post_id',
            'category_id'
        );
    }

    public function images()
    {
        return $this->hasMany(BlogImage::class, 'post_id');
    }

    public function meta()
    {
        return $this->hasOne(BlogPostMeta::class, 'post_id');
    }

    protected $casts = [
    'published_at' => 'datetime',
];

}
