<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class AnnouncementState extends Pivot
{
    protected $table = 'announcement_state';

    protected $fillable = [
        'announcement_id',
        'state_id',
    ];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }
}
