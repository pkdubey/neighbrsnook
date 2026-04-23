<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class BusinessMedia extends Model
{
    
    protected $fillable = [
        'biz_id',
        'media_url',
        'type',
    ];

    // 🔁 Relationships
    public function business()
    {
        return $this->belongsTo(Business::class, 'biz_id');
    }
}
