<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WelcomeAction extends Model
{
    protected $fillable = [
        'user_id',
        'welcome_id',
        'like_status',
        'bookey_status',
    ];

    public function welcome()
    {
        return $this->belongsTo(Welcome::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected $casts = [
        'like_status' => 'boolean',
        'bookey_status' => 'boolean',
    ];
}
