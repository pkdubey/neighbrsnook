<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappMessage extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_messages'; // Specify the table name
    protected $primaryKey = 'id'; // Specify the primary key

    // Define the columns that are mass assignable
    protected $fillable = [
        'message_id',
        'phone',
        'status',
        'type',
        'count',
        'm_count',
        'created_at',
        'updated_at',
    ];

    // Set timestamps to false if not using Laravel's auto-managed timestamps
    public $timestamps = true; 
}
