<?php
// App\Models\BusinessDocument.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;

class BusinessDocument extends Model
{

    protected $fillable = [
        'biz_id',
        'doc',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'biz_id');
    }
}

