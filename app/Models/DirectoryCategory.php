<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DirectoryCategory extends Model
{
    protected $table = 'directory_categories';

    protected $fillable = [
        'title',
        'status',
        'typeimage',
        'createdon',
        'createby',
    ];

    public function directories()
    {
        return $this->hasMany(Directory::class, 'category_id');
    }
}
