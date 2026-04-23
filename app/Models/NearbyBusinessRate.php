<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessRate extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_rates';

    protected $fillable = [
        'business_id',
        'rate_type',
        'name',
        'description',
        'amount',
        'currency',
        'min_duration',
        'max_duration',
        'is_negotiable',
        'tax_percentage',
        'service_fee',
        'additional_terms',
        'status',
        'sort_order'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'tax_percentage' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'is_negotiable' => 'boolean',
        'status' => 'boolean',
        'min_duration' => 'integer',
        'max_duration' => 'integer',
        'sort_order' => 'integer'
    ];

    protected $appends = [
        'formatted_amount',
        'duration_text',
        'rate_type_label',
        'tax_amount',
        'subtotal',
        'total_amount'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    // Accessors
    public function getFormattedAmountAttribute()
    {
        return $this->currency . ' ' . number_format($this->amount, 2);
    }

    public function getTotalAmountAttribute()
    {
        return $this->amount + $this->service_fee + ($this->amount * $this->tax_percentage / 100);
    }

    public function getFormattedTotalAttribute()
    {
        return $this->currency . ' ' . number_format($this->total_amount, 2);
    }

    public function getDurationTextAttribute()
    {
        if (!$this->min_duration && !$this->max_duration) {
            return null;
        }
        
        $unit = $this->rate_type == 'hourly' ? 'hour' : 
                ($this->rate_type == 'daily' ? 'day' : 
                ($this->rate_type == 'weekly' ? 'week' : 
                ($this->rate_type == 'monthly' ? 'month' : 'unit')));
        
        if ($this->min_duration && $this->max_duration) {
            return "{$this->min_duration} - {$this->max_duration} {$unit}s";
        } elseif ($this->min_duration) {
            return "Min. {$this->min_duration} {$unit}" . ($this->min_duration > 1 ? 's' : '');
        } elseif ($this->max_duration) {
            return "Max. {$this->max_duration} {$unit}" . ($this->max_duration > 1 ? 's' : '');
        }
        
        return null;
    }

    public function getRateTypeLabelAttribute()
    {
        $labels = [
            'hourly' => 'Per Hour',
            'daily' => 'Per Day',
            'weekly' => 'Per Week',
            'monthly' => 'Per Month',
            'fixed' => 'Fixed Price',
            'custom' => 'Custom'
        ];
        
        return $labels[$this->rate_type] ?? ucfirst($this->rate_type);
    }

    public function getTaxAmountAttribute()
    {
        return ($this->amount * $this->tax_percentage) / 100;
    }

    public function getSubtotalAttribute()
    {
        return $this->amount + $this->service_fee;
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('rate_type', $type);
    }

    public function scopeNegotiable($query)
    {
        return $query->where('is_negotiable', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('amount');
    }
}