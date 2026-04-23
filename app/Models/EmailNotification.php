<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailNotification extends Model
{
    protected $table = 'email_notification';

    protected $fillable = [
        'module',
        'subject',
        'message',
        'user_id',
        'update_by',
        'updated_at',
        'transaction_name'
    ];

    public $timestamps = false; // manually updated_at handle karenge
}
