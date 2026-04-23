<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessSave extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_saves';

    protected $fillable = ['business_id', 'user_id'];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
