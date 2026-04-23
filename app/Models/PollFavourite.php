<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class PollFavourite extends Model
{
    use HidesDeactivatedUserData;
    protected $fillable = [
        'poll_id',
        'user_id',
    ];

    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    
}
