<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappUser extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_users';

    protected $fillable = [
        'phone',
        'name',
        'createddate',
        'second_step_message_count',
        'third_step_message_count',
        'second_step_status',
        'third_step_status',
        'neighbourhood',
        'verified'
    ];

  
   public function productions()
{
    return $this->hasMany(WhatsappProduction::class, 'phone', 'phone');
}
}
