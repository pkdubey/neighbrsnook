<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class AnnouncementNeighborhood extends Pivot
{
    protected $table = 'announcement_neighborhood';

    protected $fillable = [
        'announcement_id',
        'neighbourhood_id',
    ];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighbourhood_id');
    }
}
