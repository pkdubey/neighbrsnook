<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HiddenNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'notifiable_type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function notifiable()
    {
        return $this->morphTo(null, 'notifiable_type', 'notifiable_id');
    }
}
