<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Directory extends Model
{
    protected $table = 'directories';

    protected $fillable = [
        'category_id',
        'name',
        'contact_one',
        'contact_two',
        'lat',
        'longt',
        'city',
        'address',
        'pincode',
        'website_links',
        'created_by',
        'created_at',
        'updated_at',
        'updated_by',
    ];

    public function category()
    {
        return $this->belongsTo(DirectoryCategory::class, 'category_id');
    }

    public function neighborhoods()
    {
        return $this->belongsToMany(Neighborhood::class, 'directory_neighborhood', 'directory_id', 'neighborhood_id')
                    ->withTimestamps();
    }

      public function cities()
    {
        return $this->belongsTo(City::class, 'city');
    }

    
}
