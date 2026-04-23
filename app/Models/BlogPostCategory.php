<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BlogPostCategory extends Model
{
    use HasFactory;

    protected $table = 'blog_post_categories';

    protected $fillable = [
        'post_id',
        'category_id'
    ];

    public $timestamps = false;

 

}
