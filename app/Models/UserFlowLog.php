<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserFlowLog extends Model
{
    protected $table = 'user_flow_logs';

    
    protected $fillable = [
        'user_id',
        'device_id',
        'api_name',
        'step',
        'flow_type',
        'request_data',
        'response_status',
        'response_data',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'request_data' => 'array',
        'response_data' => 'array',
    ];

    public function user(){
       return $this->belongsTo(User::class, 'user_id', 'id');
    }
    
}