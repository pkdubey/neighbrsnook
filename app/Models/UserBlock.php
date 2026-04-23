<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserBlock extends Model
{
    protected $table = 'user_blocks';

    protected $fillable = [
        'blocker_id',
        'blocked_id',
    ];

    // Blocker user (jo block karta hai)
    public function blocker()
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    // Blocked user (jo block hua hai)
    public function blocked()
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }
}
