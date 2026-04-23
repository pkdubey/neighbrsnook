<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Awaiting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'dob',
        'address',
        'status',
        'await_msg_id',
        'custom_msg',
        'await_by'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function awaitMsg()
    {
        return $this->belongsTo(AwaitMsg::class, 'await_msg_id');
    }

    public function awaitBy()
    {
        return $this->belongsTo(Admin::class, 'await_by', 'id');
    }
}
