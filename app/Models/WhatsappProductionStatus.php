<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WhatsappProductionStatus extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_production_status';

    protected $fillable = [
        'production_id',
        'status',
        'raw_payload',
    ];

    /**
     * Relation: Status belongs to one Production message
     */
    public function production()
    {
        return $this->belongsTo(WhatsappProduction::class, 'production_id');
    }
    
}
