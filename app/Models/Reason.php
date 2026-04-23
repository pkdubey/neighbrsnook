<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reason extends Model
{
    use HasFactory;

    protected $fillable = [
        'reason_name',
        'status',
        'admin_id'
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_reason');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
