<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationMessage extends Model
{
    use HasFactory;

    protected $table = 'registration_messages';

    protected $fillable = [
        'title',
        'message',
        'status',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'status' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by', 'id');
    }

    public function updater()
    {
        return $this->belongsTo(Admin::class, 'updated_by', 'id');
    }
}
