<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class AnnouncementCountry extends Pivot
{
    protected $table = 'announcement_country';

    protected $fillable = [
        'announcement_id',
        'country_id',
    ];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }
}
