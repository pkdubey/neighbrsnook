<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ContactUs extends Model
{
    use HasFactory;

    protected $table = 'contact_us';

    protected $fillable = [
        'user_id',
        'phone_no',
        'email',
        'message',
        'status',
        'remarks',
        'processed_on',
    ];

    protected $casts = [
        'processed_on' => 'datetime',
    ];

    // Relationship: ContactUs belongs to a User
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
