<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Approval extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'dob',
        'address',
        'status',
        'verified_by',
        'remarks',
        'referal_approval_id'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(Admin::class, 'verified_by', 'id');
    }


    public function referedid()
    {
        return $this->belongsTo(Referral::class, 'referal_approval_id', 'id');
    }
}
