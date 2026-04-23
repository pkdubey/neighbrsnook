<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class AnnouncementCity extends Pivot
{
    protected $table = 'announcement_city';

    protected $fillable = [
        'announcement_id',
        'city_id',
    ];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }
}
