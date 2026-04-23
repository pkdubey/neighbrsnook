<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessTariffSlab extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_tariff_slabs';

    protected $fillable = [
        'tariff_id',
        'min_value',
        'max_value',
        'rate',
        'rate_type',
        'description',
        'sort_order'
    ];

    protected $casts = [
        'min_value' => 'integer',
        'max_value' => 'integer',
        'rate' => 'decimal:2',
        'sort_order' => 'integer'
    ];

    protected $appends = [
        'rate_display'
    ];

    public function tariff()
    {
        return $this->belongsTo(NearbyBusinessTariff::class, 'tariff_id');
    }

    public function getRateDisplayAttribute()
    {
        switch ($this->rate_type) {
            case 'percentage':
                return $this->rate . '%';
            case 'per_unit':
                return '₹' . $this->rate . ' per unit';
            default:
                return '₹' . $this->rate;
        }
    }

    public function getRangeDisplayAttribute()
    {
        if ($this->max_value == PHP_INT_MAX) {
            return $this->min_value . '+';
        }
        
        return $this->min_value . ' - ' . $this->max_value;
    }

    // Scopes
    public function scopeOrdered($query)
    {
        return $query->orderBy('min_value')->orderBy('sort_order');
    }
}