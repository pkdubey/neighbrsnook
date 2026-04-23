<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
class SponsorPostState extends Pivot
{
    protected $table = 'sponsor_post_state';

    protected $fillable = [
        'sponsor_post_id',
        'state_id'
    ];

    public function sponsorPost()
    {
        return $this->belongsTo(SponsorPost::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }
}
