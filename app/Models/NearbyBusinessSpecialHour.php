<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessSpecialHour extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_special_hours';

    protected $fillable = [
        'business_id',
        'date',
        'is_closed',
        'open_time',
        'close_time',
        'reason'
    ];

    protected $casts = [
        'date' => 'date',
        'is_closed' => 'boolean',
        'open_time' => 'datetime:H:i',
        'close_time' => 'datetime:H:i'
    ];

    protected $appends = [
        'hours_display',
        'is_today',
        'is_upcoming',
        'is_past'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    // Accessors
    public function getHoursDisplayAttribute()
    {
        if ($this->is_closed) {
            return 'Closed';
        }
        
        $open = $this->open_time ? $this->open_time->format('g:i A') : '';
        $close = $this->close_time ? $this->close_time->format('g:i A') : '';
        
        return $open . ' - ' . $close;
    }

    public function getIsTodayAttribute()
    {
        return $this->date->isToday();
    }

    public function getIsUpcomingAttribute()
    {
        return $this->date->isFuture();
    }

    public function getIsPastAttribute()
    {
        return $this->date->isPast();
    }

    public function getFormattedDateAttribute()
    {
        return $this->date->format('l, jS F Y');
    }

    // Scopes
    public function scopeUpcoming($query)
    {
        return $query->where('date', '>=', now()->startOfDay())
            ->orderBy('date');
    }

    public function scopePast($query)
    {
        return $query->where('date', '<', now()->startOfDay())
            ->orderBy('date', 'desc');
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }

    public function scopeClosed($query)
    {
        return $query->where('is_closed', true);
    }

    public function scopeOpen($query)
    {
        return $query->where('is_closed', false);
    }
}