<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeactivatedUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'duration_days',
        'deactivated_at',
        'reactivated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
