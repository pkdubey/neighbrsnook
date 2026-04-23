<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserHold extends Model
{
    use HasFactory;

    protected $table = 'user_holds';

    protected $fillable = [
        'user_id',
        'hold_by',
        'remarks'
    ];

    // Relation with User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relation with Admin
    public function holdBy()
    {
        return $this->belongsTo(Admin::class, 'hold_by', 'id');
    }
}
