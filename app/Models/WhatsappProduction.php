<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WhatsappProduction extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_production';

    protected $fillable = [
        'phone',
        'wamid',

        'failed_count',
    ];

    /**
     * Relation: One Production message has many statuses
     */
    public function statuses()
    {
        return $this->hasMany(WhatsappProductionStatus::class, 'production_id');
    }

    public function latestStatus()
    {
        return $this->hasOne(WhatsappProductionStatus::class, 'production_id')
            ->latestOfMany();
    }

    
    // WhatsappProduction.php
    public function user()
    {
        return $this->belongsTo(WhatsappUser::class, 'phone', 'phone');
    }
}
