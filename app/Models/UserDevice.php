<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserDevice extends Model
{
    use HasFactory;

    protected $table = 'user_devices';

    protected $fillable = [
        'user_id',
        'device_id',
        'device_model',
        'device_platform',
        'device_imei',
        'logout_status',
        'version'
    ];


     protected $casts = [
        'logout_status' => 'boolean',
     ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
