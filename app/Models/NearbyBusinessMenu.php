<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessMenu extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_menus';

    protected $fillable = [
        'business_id',
        'category_id',
        'name',
        'description',
        'price',
        'discount_price',
        'currency',
        'is_vegetarian',
        'is_spicy',
        'is_popular',
        'preparation_time',
        'calories',
        'serving_size',
        'menu_image',
        'sort_order',
        'status'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'is_vegetarian' => 'boolean',
        'is_spicy' => 'boolean',
        'is_popular' => 'boolean',
        'status' => 'boolean',
        'preparation_time' => 'integer',
        'calories' => 'integer',
        'sort_order' => 'integer'
    ];

    protected $appends = [
        'menu_image_url',
        'final_price',
        'discount_percentage',
        'has_discount',
        'formatted_price',
        'formatted_final_price'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function category()
    {
        return $this->belongsTo(NearbyBusinessMenuCategory::class, 'category_id');
    }

    // Accessors
    public function getMenuImageUrlAttribute()
    {
        return $this->menu_image ? asset('storage/' . $this->menu_image) : null;
    }

    public function getFinalPriceAttribute()
    {
        return $this->discount_price ?? $this->price;
    }

    public function getDiscountPercentageAttribute()
    {
        if (!$this->discount_price || $this->price == 0) {
            return 0;
        }
        
        return round((($this->price - $this->discount_price) / $this->price) * 100, 2);
    }

    public function getHasDiscountAttribute()
    {
        return !is_null($this->discount_price) && $this->discount_price < $this->price;
    }

    public function getFormattedPriceAttribute()
    {
        return $this->currency . ' ' . number_format($this->price, 2);
    }

    public function getFormattedFinalPriceAttribute()
    {
        return $this->currency . ' ' . number_format($this->final_price, 2);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeVegetarian($query)
    {
        return $query->where('is_vegetarian', true);
    }

    public function scopeNonVegetarian($query)
    {
        return $query->where('is_vegetarian', false);
    }

    public function scopeSpicy($query)
    {
        return $query->where('is_spicy', true);
    }

    public function scopePopular($query)
    {
        return $query->where('is_popular', true);
    }

    public function scopeDiscounted($query)
    {
        return $query->whereNotNull('discount_price')
            ->whereColumn('discount_price', '<', 'price');
    }

    public function scopeInCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopePriceRange($query, $min, $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}