<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WhatsappUserStatus extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_user_status';

    protected $fillable = [
        'user_id',
        'whatsapp_opt_out',
        'last_template_sent',
        'last_sent_at',
        'last_failed_code',
        'failed_count',
        'last_failed_at',
        'is_paused',
    ];

    protected $casts = [
        'whatsapp_opt_out' => 'boolean',
        'is_paused'        => 'boolean',
        'last_sent_at'     => 'datetime',
        'last_failed_at'   => 'datetime',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function canSendMessage()
    {
        if ($this->whatsapp_opt_out) {
            return false;
        }

        if ($this->is_paused && $this->last_failed_at) {
            if (now()->diffInHours($this->last_failed_at) < 48) {
                return false;
            }
        }

        return true;
    }

 
    public function markEcosystemFailure()
    {
        $this->increment('failed_count');

        $this->update([
            'last_failed_code' => 131049,
            'last_failed_at'   => now(),
            'is_paused'        => 1,
        ]);
    }

  
    public function resetFailures()
    {
        $this->update([
            'failed_count'     => 0,
            'last_failed_code' => null,
            'is_paused'        => 0,
        ]);
    }
}