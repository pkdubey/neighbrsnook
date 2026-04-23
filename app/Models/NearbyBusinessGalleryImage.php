<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessGalleryImage extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_gallery_images';

    protected $fillable = [
        'business_id',
        'image_path',
        'sort_order'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function getImageUrlAttribute()
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }
}