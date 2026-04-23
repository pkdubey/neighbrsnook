<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessTariff extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_tariffs';

    protected $fillable = [
        'business_id',
        'name',
        'description',
        'tariff_type',
        'applies_to',
        'applies_to_id',
        'valid_from',
        'valid_to',
        'days_of_week',
        'time_from',
        'time_to',
        'conditions',
        'status'
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'time_from' => 'datetime:H:i',
        'time_to' => 'datetime:H:i',
        'status' => 'boolean',
        'days_of_week' => 'array',
        'conditions' => 'array'
    ];

    protected $appends = [
        'is_active',
        'validity_period',
        'applicable_days_text',
        'time_range'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function slabs()
    {
        return $this->hasMany(NearbyBusinessTariffSlab::class, 'tariff_id')->orderBy('min_value');
    }

    // Accessors
    public function getIsActiveAttribute()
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
        
        if ($this->days_of_week && !in_array($now->dayOfWeek, $this->days_of_week)) {
            return false;
        }
        
        if ($this->time_from && $this->time_from > $now->format('H:i:s')) {
            return false;
        }
        
        if ($this->time_to && $this->time_to < $now->format('H:i:s')) {
            return false;
        }
        
        return true;
    }

    public function getValidityPeriodAttribute()
    {
        if (!$this->valid_from && !$this->valid_to) {
            return 'Always valid';
        }
        
        if ($this->valid_from && !$this->valid_to) {
            return 'Valid from ' . $this->valid_from->format('d M Y');
        }
        
        if (!$this->valid_from && $this->valid_to) {
            return 'Valid until ' . $this->valid_to->format('d M Y');
        }
        
        return $this->valid_from->format('d M Y') . ' - ' . $this->valid_to->format('d M Y');
    }

    public function getApplicableDaysTextAttribute()
    {
        if (!$this->days_of_week || empty($this->days_of_week)) {
            return 'All days';
        }
        
        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        $selectedDays = array_map(function($day) use ($days) {
            return $days[$day] ?? $day;
        }, $this->days_of_week);
        
        return implode(', ', $selectedDays);
    }

    public function getTimeRangeAttribute()
    {
        if (!$this->time_from && !$this->time_to) {
            return 'All day';
        }
        
        if ($this->time_from && !$this->time_to) {
            return 'From ' . $this->time_from->format('H:i');
        }
        
        if (!$this->time_from && $this->time_to) {
            return 'Until ' . $this->time_to->format('H:i');
        }
        
        return $this->time_from->format('H:i') . ' - ' . $this->time_to->format('H:i');
    }

    // Methods
    public function calculatePrice($quantity = 1)
    {
        if ($this->tariff_type == 'slab') {
            $slab = $this->slabs()
                ->where('min_value', '<=', $quantity)
                ->where('max_value', '>=', $quantity)
                ->first();
                
            if ($slab) {
                if ($slab->rate_type == 'percentage') {
                    return ($slab->rate / 100) * $quantity;
                } elseif ($slab->rate_type == 'per_unit') {
                    return $slab->rate * $quantity;
                }
                return $slab->rate;
            }
        }
        
        return null;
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
            });
    }

    public function scopeByType($query, $type)
    {
        return $query->where('tariff_type', $type);
    }

    public function scopeAppliesTo($query, $type, $id = null)
    {
        $query->where('applies_to', $type);
        
        if ($id) {
            $query->where('applies_to_id', $id);
        }
        
        return $query;
    }
}