<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WhatsappNonRegistered extends Model
{
    use HasFactory;

    protected $fillable = [
        'phone',
        'name',
        'wamid',
        'failed_count',
    ];


      public function statuses()
    {
        return $this->hasMany(WhatsappNonRegisteredStatus::class, 'non_registered_id');
    }

    public function latestStatus()
    {
        return $this->hasOne(WhatsappNonRegisteredStatus::class, 'non_registered_id')
                    ->latestOfMany();
    }
}
