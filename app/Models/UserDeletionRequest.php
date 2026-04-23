<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserDeletionRequest extends Model
{
    protected $fillable = ['user_id', 'requested_at', 'deletion_scheduled_at', 'cancelled_at', 'deleted_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
