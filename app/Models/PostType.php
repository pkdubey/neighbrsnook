<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class PostType extends Model
{
    
    protected $fillable = [
        'title',
        'status',
        'is_deleted',
        'created_by'
    ];

     protected $casts = [
        'status' => 'boolean',
        'is_deleted' => 'boolean',
    ];

    public function posts()
    {
        return $this->hasMany(Post::class);
    }
}
