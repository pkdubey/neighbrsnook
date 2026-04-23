<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
class SponsorPostNeighborhood extends Pivot
{
    protected $table = 'sponsor_post_neighborhood';

    protected $fillable = [
        'sponsor_post_id',
        'neighborhood_id'
    ];

    public function sponsorPost()
    {
        return $this->belongsTo(SponsorPost::class);
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }
}
