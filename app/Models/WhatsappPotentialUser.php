<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappPotentialUser extends Model
{
    use HasFactory;

    /**
     * Table name
     */
    protected $table = 'whatsapp_potential_users';

    /**
     * Primary key
     */
    protected $primaryKey = 'id';

    /**
     * Columns that can be mass assigned
     */
    protected $fillable = [
        'phone_number',
    ];

    /**
     * Disable timestamps since your table doesn’t use Laravel’s default created_at/updated_at
     */
    public $timestamps = false;

    /**
     * If you want to treat created_at as a normal column (not timestamp auto-managed)
     */
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
    ];
}
