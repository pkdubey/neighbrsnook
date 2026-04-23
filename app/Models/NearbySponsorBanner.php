<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbySponsorBanner extends Model
{
    use HasFactory;

    protected $table = 'nearby_sponsor_banners';

    protected $fillable = [
        'business_id',
        'title',
        'description',
        'start_date',
        'end_date',
        'priority',
        'status'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'status' => 'boolean',
        'priority' => 'integer'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function images()
    {
        return $this->hasMany(NearbySponsorBannerImage::class, 'banner_id')->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->hasOne(NearbySponsorBannerImage::class, 'banner_id')->where('is_primary', true);
    }

    public function scopeActive($query)
    {
        return $query->where('status', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());
    }

    public function getIsActiveAttribute()
    {
        return $this->status && 
               $this->start_date <= now() && 
               $this->end_date >= now();
    }
}
