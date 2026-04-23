<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $primaryKey = 'app_id';

    protected $fillable = [
        'max_file_upload_count',
        'max_direct_messages',
        'image_size_limit_mb',
        'video_size_limit_mb',
        'pdf_size_limit_mb',
        'facebook_url',
        'twitter_url',
        'instagram_url',
        'website_url',
        'cover_image_path',
        'android_image_path',
        'ios_image_path',
        'contact_email',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
