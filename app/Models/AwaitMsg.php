<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AwaitMsg extends Model
{
    protected $table = 'await_msg';

    protected $fillable = [
        'await_msg',
        'msg_type',
        'created_at',
        'updated_at',
    ];

    public $timestamps = true;

   
}
