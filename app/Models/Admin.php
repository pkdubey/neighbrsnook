<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'username',
        'email',
        'password',
        'name',
        'last_name',
        'phone_no',
        'city_name',
        'country',
        'address',
        'status',
        'role_id' // 👈 Add this
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function awaitHistories()
    {
        return $this->hasMany(AwaitHistory::class, 'awaited_by', 'id');
    }


    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function awaitings()
    {
        return $this->hasMany(Awaiting::class, 'await_by', 'id');
    }

    // Admin → Approvals
    public function approvals()
    {
        return $this->hasMany(Approval::class, 'verified_by', 'id');
    }

    public function processedReachouts()
    {
        return $this->hasMany(UserNeighborhoodReachoutStatus::class, 'processed_by');
    }

    public function userHolds()
    {
        return $this->hasMany(UserHold::class, 'hold_by', 'id');
    }
	
	public function createdRegistrationMessages()
    {
        return $this->hasMany(RegistrationMessage::class, 'created_by', 'id');
    }

    public function updatedRegistrationMessages()
    {
        return $this->hasMany(RegistrationMessage::class, 'updated_by', 'id');
    }
}
