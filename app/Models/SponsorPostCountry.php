<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
class SponsorPostCountry extends Pivot
{
    protected $table = 'sponsor_post_country';

    protected $fillable = [
        'sponsor_post_id',
        'country_id'
    ];

    public function sponsorPost()
    {
        return $this->belongsTo(SponsorPost::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }
}
