<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessMenuCategory extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_menu_categories';

    protected $fillable = [
        'business_id',
        'name',
        'description',
        'icon',
        'sort_order',
        'status'
    ];

    protected $casts = [
        'status' => 'boolean',
        'sort_order' => 'integer'
    ];

    protected $appends = [
        'icon_url'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function menuItems()
    {
        return $this->hasMany(NearbyBusinessMenu::class, 'category_id')->orderBy('sort_order');
    }

    public function activeMenuItems()
    {
        return $this->hasMany(NearbyBusinessMenu::class, 'category_id')
            ->where('status', true)
            ->orderBy('sort_order');
    }

    public function getIconUrlAttribute()
    {
        return $this->icon ? asset('storage/' . $this->icon) : null;
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}