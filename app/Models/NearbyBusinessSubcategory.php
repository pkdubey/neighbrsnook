<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessSubcategory extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_subcategories';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'icon',
        'synonyms',
        'description',
        'status',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'status' => 'boolean',
        'synonyms' => 'array'
    ];

    public function category()
    {
        return $this->belongsTo(NearbyBusinessCategory::class, 'category_id');
    }

    public function businesses()
    {
        return $this->hasMany(NearbyBusiness::class, 'subcategory_id');
    }

    public function activeBusinesses()
    {
        return $this->hasMany(NearbyBusiness::class, 'subcategory_id')
            ->where('status', 1)
            ->where('active_status', 1);
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }

    public function getIconUrlAttribute()
    {
        return $this->icon ? asset('storage/' . $this->icon) : null;
    }

    public function getSynonymArrayAttribute()
    {
        return is_array($this->synonyms) ? $this->synonyms : [];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }
}