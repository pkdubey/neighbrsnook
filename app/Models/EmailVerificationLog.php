<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EmailVerificationLog extends Model
{
    use HasFactory;

    protected $table = 'email_verification_logs';

    protected $fillable = [
        'user_id',
        'email',
        'result_status',
    ];

    protected $casts = [
        'result_status' => 'boolean',  // Interprets 0 or 1 as false/true
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
