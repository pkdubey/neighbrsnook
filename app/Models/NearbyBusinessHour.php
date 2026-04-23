<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessHour extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_hours';

    protected $fillable = [
        'business_id',
        'day_of_week',
        'is_closed',
        'open_time',
        'close_time',
        'break_start',
        'break_end',
        'is_24_hours',
        'slot_duration',
        'max_advance_booking_days',
        'notes',
        'sort_order'
    ];

    protected $casts = [
        'is_closed' => 'boolean',
        'is_24_hours' => 'boolean',
        'day_of_week' => 'integer',
        'slot_duration' => 'integer',
        'max_advance_booking_days' => 'integer',
        'sort_order' => 'integer',
        'open_time' => 'datetime:H:i',
        'close_time' => 'datetime:H:i',
        'break_start' => 'datetime:H:i',
        'break_end' => 'datetime:H:i'
    ];

    protected $appends = [
        'day_name',
        'short_day_name',
        'hours_display',
        'break_display',
        'is_today',
        'is_open_now',
        'time_slots'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    // Accessors
    public function getDayNameAttribute()
    {
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        return $days[$this->day_of_week] ?? 'Unknown';
    }

    public function getShortDayNameAttribute()
    {
        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        return $days[$this->day_of_week] ?? 'Unknown';
    }

    public function getHoursDisplayAttribute()
    {
        if ($this->is_closed) {
            return 'Closed';
        }
        
        if ($this->is_24_hours) {
            return 'Open 24 Hours';
        }
        
        $open = $this->open_time ? $this->open_time->format('g:i A') : '';
        $close = $this->close_time ? $this->close_time->format('g:i A') : '';
        
        return $open . ' - ' . $close;
    }

    public function getBreakDisplayAttribute()
    {
        if (!$this->break_start || !$this->break_end) {
            return null;
        }
        
        $start = $this->break_start->format('g:i A');
        $end = $this->break_end->format('g:i A');
        
        return "Break: {$start} - {$end}";
    }

    public function getIsTodayAttribute()
    {
        return $this->day_of_week == now()->dayOfWeek;
    }

    public function getIsOpenNowAttribute()
    {
        if ($this->is_closed) {
            return false;
        }
        
        $now = now();
        $currentTime = $now->format('H:i:s');
        
        if ($this->is_24_hours) {
            return true;
        }
        
        // Check if within break time
        if ($this->break_start && $this->break_end) {
            if ($currentTime >= $this->break_start->format('H:i:s') && 
                $currentTime <= $this->break_end->format('H:i:s')) {
                return false;
            }
        }
        
        return $currentTime >= $this->open_time->format('H:i:s') && 
               $currentTime <= $this->close_time->format('H:i:s');
    }

    public function getTimeSlotsAttribute()
    {
        if ($this->is_closed || $this->is_24_hours || !$this->slot_duration) {
            return [];
        }
        
        $slots = [];
        $start = strtotime($this->open_time->format('H:i'));
        $end = strtotime($this->close_time->format('H:i'));
        $duration = $this->slot_duration * 60;
        
        for ($time = $start; $time < $end; $time += $duration) {
            $slotStart = date('H:i', $time);
            $slotEnd = date('H:i', $time + $duration);
            
            // Skip if within break time
            if ($this->break_start && $this->break_end) {
                $breakStart = strtotime($this->break_start->format('H:i'));
                $breakEnd = strtotime($this->break_end->format('H:i'));
                
                if ($time >= $breakStart && $time < $breakEnd) {
                    continue;
                }
            }
            
            $slots[] = [
                'start' => $slotStart,
                'end' => $slotEnd,
                'start_formatted' => date('g:i A', $time),
                'end_formatted' => date('g:i A', $time + $duration),
                'available' => true
            ];
        }
        
        return $slots;
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->where('is_closed', false);
    }

    public function scopeClosed($query)
    {
        return $query->where('is_closed', true);
    }

    public function scopeForDay($query, $day)
    {
        return $query->where('day_of_week', $day);
    }

    public function scopeForToday($query)
    {
        return $query->where('day_of_week', now()->dayOfWeek);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('day_of_week')->orderBy('sort_order');
    }
}