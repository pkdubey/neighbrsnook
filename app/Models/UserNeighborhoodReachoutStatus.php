<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserNeighborhoodReachoutStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_neighborhood_request_id',
        'processed',
        'rejected',
        'processed_by',
        'remarks',
    ];

    protected $casts = [
        'processed' => 'boolean',
        'rejected' => 'boolean',
    ];

    // Relation with Request
    public function request()
    {
        return $this->belongsTo(UserNeighborhoodRequest::class, 'user_neighborhood_request_id');
    }

    // Relation with Admin
    public function processedBy()
    {
        return $this->belongsTo(Admin::class, 'processed_by');
    }
}
