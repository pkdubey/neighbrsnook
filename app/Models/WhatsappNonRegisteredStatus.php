<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WhatsappNonRegisteredStatus extends Model
{
    use HasFactory;
    protected $table = 'whatsapp_non_registered_status';


    protected $fillable = [
        'non_registered_id',
        'status',
        'raw_payload',
    ];

    public function nonRegistered()
    {
        return $this->belongsTo(WhatsappNonRegistered::class, 'non_registered_id');
    }

    
}
