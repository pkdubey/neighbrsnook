<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BlogAuthor extends Model
{
    use HasFactory;

    protected $table = 'blog_authors';

    protected $fillable = [
       
        'name',
        'email'
    ];

    public function posts()
    {
        return $this->hasMany(BlogPost::class, 'author_id');
    }
}
