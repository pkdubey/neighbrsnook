<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppBlocked extends Model
{
    protected $table = "whats_app_blocked";
    public $timestamps = true;
    protected $fillable = [
        'number'
    ];
}
