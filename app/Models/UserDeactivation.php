<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserDeactivation extends Model
{
    protected $fillable = ['user_id', 'allow_days', 'deactivated_at', 'reactivated_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
