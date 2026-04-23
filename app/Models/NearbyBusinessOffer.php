<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessOffer extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_offers';

    protected $fillable = [
        'business_id',
        'offer_type',
        'offer_code',
        'title',
        'description',
        'discount_type',
        'discount_value',
        'valid_from',
        'valid_to',
        'usage_limit',
        'per_user_limit',
        'used_count',
        'min_order_value',
        'max_discount_amount',
        'applicable_on',
        'applicable_ids',
        'days_of_week',
        'time_from',
        'time_to',
        'terms_conditions',
        'tnc',
        'redemption_instructions',
        'offer_image',
        'meta_data',
        'priority',
        'featured',
        'status'
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'status' => 'boolean',
        'featured' => 'boolean',
        'discount_value' => 'decimal:2',
        'min_order_value' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'usage_limit' => 'integer',
        'per_user_limit' => 'integer',
        'used_count' => 'integer',
        'priority' => 'integer',
        'meta_data' => 'json',
        'applicable_ids' => 'array',
        'days_of_week' => 'array'
    ];

    protected $appends = [
        'image_url',
        'is_valid',
        'is_expired',
        'is_upcoming',
        'discount_display',
        'usage_percentage'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function images()
    {
        return $this->hasMany(NearbyOfferImage::class, 'offer_id')->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->hasOne(NearbyOfferImage::class, 'offer_id')->where('is_primary', true);
    }

    // Accessors
    public function getImageUrlAttribute()
    {
        if ($this->offer_image) {
            return asset('storage/' . $this->offer_image);
        }
        
        $primaryImage = $this->primaryImage()->first();
        return $primaryImage ? asset('storage/' . $primaryImage->image_path) : null;
    }

    public function getAllImagesUrlsAttribute()
    {
        $urls = [];
        
        if ($this->offer_image) {
            $urls[] = asset('storage/' . $this->offer_image);
        }
        
        foreach ($this->images as $image) {
            $urls[] = asset('storage/' . $image->image_path);
        }
        
        return $urls;
    }

    public function getIsValidAttribute()
    {
        $now = now();
        
        if (!$this->status) {
            return false;
        }
        
        if ($this->valid_from && $this->valid_from->startOfDay() > $now) {
            return false;
        }
        
        if ($this->valid_to && $this->valid_to->endOfDay() < $now) {
            return false;
        }
        
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) {
            return false;
        }
        
        // Check day of week
        if ($this->days_of_week && !in_array($now->dayOfWeek, $this->days_of_week)) {
            return false;
        }
        
        // Check time range
        if ($this->time_from && $this->time_from > $now->format('H:i:s')) {
            return false;
        }
        
        if ($this->time_to && $this->time_to < $now->format('H:i:s')) {
            return false;
        }
        
        return true;
    }

    public function getIsExpiredAttribute()
    {
        if (!$this->valid_to) {
            return false;
        }
        
        return $this->valid_to->endOfDay() < now();
    }

    public function getIsUpcomingAttribute()
    {
        if (!$this->valid_from) {
            return false;
        }
        
        return $this->valid_from->startOfDay() > now();
    }

    public function getDiscountDisplayAttribute()
    {
        switch ($this->discount_type) {
            case 'percentage':
                return $this->discount_value . '% OFF';
            case 'fixed':
                return '₹' . number_format($this->discount_value, 2) . ' OFF';
            case 'bogo':
                return 'Buy One Get One';
            default:
                return '';
        }
    }

    public function getUsagePercentageAttribute()
    {
        if (!$this->usage_limit) {
            return null;
        }
        
        return round(($this->used_count / $this->usage_limit) * 100, 2);
    }

    public function getTermsConditionsAttribute($value)
    {
        return $value ?: $this->tnc;
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeValid($query)
    {
        $now = now();
        
        return $query->where('status', true)
            ->where(function($q) use ($now) {
                $q->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', $now);
            })
            ->where(function($q) use ($now) {
                $q->whereNull('valid_to')
                  ->orWhere('valid_to', '>=', $now);
            })
            ->where(function($q) {
                $q->whereNull('usage_limit')
                  ->orWhereColumn('used_count', '<', 'usage_limit');
            });
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('offer_type', $type);
    }

    public function scopeByCode($query, $code)
    {
        return $query->where('offer_code', $code);
    }

    public function scopeApplicableTo($query, $type, $ids = [])
    {
        $query->where('applicable_on', $type);
        
        if (!empty($ids)) {
            $query->where(function($q) use ($ids) {
                $q->whereNull('applicable_ids')
                  ->orWhere('applicable_ids', '[]')
                  ->orWhere(function($sub) use ($ids) {
                      foreach ($ids as $id) {
                          $sub->orWhereJsonContains('applicable_ids', $id);
                      }
                  });
            });
        }
        
        return $query;
    }
}