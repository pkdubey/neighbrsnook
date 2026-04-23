<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserDefaultSetting extends Model
{
    use HasFactory;

    protected $table = 'user_default_settings';

    protected $fillable = [
        'user_id',
        'address_visibility',
        'profession_visibility',
        'emergency_phone_visibility',
        'phone_visibility',
        'show_email',

        'post_module_inapp_notification',
        'post_module_email_notification',

        'poll_module_inapp_notification',
        'poll_module_email_notification',

        'event_module_inapp_notification',
        'event_module_email_notification',

        'direct_message_module_inapp_notification',
        'direct_message_module_email_notification',

        'group_module_inapp_notification',
        'group_module_email_notification',

        'business_module_inapp_notification',
        'business_module_email_notification',

        'market_module_inapp_notification',
        'market_module_email_notification',
    ];

    protected $casts = [
        'address_visibility' => 'boolean',
        'profession_visibility' => 'boolean',
        'emergency_phone_visibility' => 'boolean',
        'phone_visibility' => 'boolean',
        'show_email' => 'boolean',

        'post_module_inapp_notification' => 'boolean',
        'post_module_email_notification' => 'boolean',

        'poll_module_inapp_notification' => 'boolean',
        'poll_module_email_notification' => 'boolean',

        'event_module_inapp_notification' => 'boolean',
        'event_module_email_notification' => 'boolean',

        'direct_message_module_inapp_notification' => 'boolean',
        'direct_message_module_email_notification' => 'boolean',

        'group_module_inapp_notification' => 'boolean',
        'group_module_email_notification' => 'boolean',

        'business_module_inapp_notification' => 'boolean',
        'business_module_email_notification' => 'boolean',

        'market_module_inapp_notification' => 'boolean',
        'market_module_email_notification' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
