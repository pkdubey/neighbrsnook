<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbySponsorBannerImage extends Model
{
    use HasFactory;

    protected $table = 'nearby_sponsor_banner_images';

    protected $fillable = [
        'banner_id',
        'image_path',
        'sort_order',
        'is_primary'
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer'
    ];

    public function banner()
    {
        return $this->belongsTo(NearbySponsorBanner::class, 'banner_id');
    }

    public function getImageUrlAttribute()
    {
        return asset('storage/' . $this->image_path);
    }
}
