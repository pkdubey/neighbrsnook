<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessCategory extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_categories';

    protected $fillable = [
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

    public function subcategories()
    {
        return $this->hasMany(NearbyBusinessSubcategory::class, 'category_id');
    }

    public function businesses()
    {
        return $this->hasMany(NearbyBusiness::class, 'category_id');
    }

    public function activeBusinesses()
    {
        return $this->hasMany(NearbyBusiness::class, 'category_id')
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

    public function scopeSearch($query, $term)
    {
        return $query->where(function($q) use ($term) {
            $q->where('name', 'LIKE', "%{$term}%")
              ->orWhereJsonContains('synonyms', $term);
        });
    }
}