<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BlogCategory extends Model
{
    use HasFactory;

    protected $table = 'blog_categories';

    protected $fillable = [
      
        'name'
    ];

    public function posts()
    {
        return $this->belongsToMany(
            BlogPost::class,
            'blog_post_categories',
            'category_id',
            'post_id'
        );
    }
}
