<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppLimit extends Model
{
      protected $table = 'app_limits';

    // Mass assignable fields
    protected $fillable = [
        
        'post_image_limit',
        'post_image_size_mb',
        'post_video_limit',
        'post_video_size_mb',
        'event_image_limit',
        'event_image_size_mb',
        'business_image_limit',
        'business_image_size_mb',
        'business_doc_limit',
        'business_doc_size_mb',
        'business_video_limit',
        'business_video_size_mb',
        'auto_delete_notification_days',
        'mpk_product_image_limit',
        'mpk_product_image_size_mb',
        'mpk_product_video_limit',
        'mpk_product_video_size_mb',
        'mpk_today_list_res_wall_limit',
        'mpk_today_list_days_wall_limit',
        'mpk_cat_list_res_wall_limit',
        'mpk_allproduct_list_res_wall_limit',
        'mpk_allproduct_list_days_wall_limit',
        'mpk_wishlist_list_res_wall_limit',
        'mpk_mylist_list_res_wall_limit',
    ];

    public $timestamps = true;
}
