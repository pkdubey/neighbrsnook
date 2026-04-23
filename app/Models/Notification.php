<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class Notification extends Model
{
    use HidesDeactivatedUserData;
    protected $fillable = [
        'transaction_id',
        'transaction_type',
        'user_id',
        'neighborhood_id',
        'title',
        'message',
        'status',
    ];

    protected $casts = [
        'status'=> 'boolean',
        ];

    // If you're using created_at and updated_at timestamps
    public $timestamps = true;

    /**
     * Polymorphic relation to the actual model (e.g., Post, Event, etc.)
     */
    public function transaction()
    {
        return $this->morphTo(null, 'transaction_type', 'transaction_id');
    }

    /**
     * Notification belongs to a user
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Notification belongs to a neighborhood
     */
    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }
}
