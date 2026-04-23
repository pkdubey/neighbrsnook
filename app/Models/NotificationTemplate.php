<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $table = 'notification_templates';

    protected $fillable = [
        'title',
        'message',
        'type',
        'variables',
        'status',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'variables' => 'array',
    ];

    public $timestamps = false; // We are manually managing updated_at
}
