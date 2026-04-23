<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\HidesDeactivatedUserData;
class GroupUser extends Model
{
    use HasFactory, HidesDeactivatedUserData;

    public $timestamps = true;

    protected $fillable = [
        'group_id',
        'user_id',
        'joined_at',
        'role',
        'status', // ✅ Added this line
    ];

    protected $casts = [
        'joined_at' => 'datetime',
    ];

    // Relationships
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
