<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AwaitHistory extends Model
{
    use HasFactory;

    protected $table = 'await_history';

    protected $fillable = [
        'user_id',
        'awaited_by',
        'custom_msg',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function awaitedBy()
    {
        return $this->belongsTo(Admin::class, 'awaited_by', 'id');
    }
}
