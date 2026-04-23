<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
class SponsorPostCity extends Pivot
{
    protected $table = 'sponsor_post_city';

    protected $fillable = [
        'sponsor_post_id',
        'city_id'
    ];

    public function sponsorPost()
    {
        return $this->belongsTo(SponsorPost::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }
}
