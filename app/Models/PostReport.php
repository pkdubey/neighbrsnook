<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;

class PostReport extends Model
{
    use HidesDeactivatedUserData;
    protected $fillable = [
        'post_id',
        'user_id',
        'admin_status',
        'admin_reject_status',
        'approved_by',
        'admin_remarks',
        'process_at',
        'reject_at',
        'business_id',
        'poll_id',
        'event_id',
        'product_id',
        'group_id',
        'report_cat_id',
        'message'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    public function approvedBy()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }


    // 💼 Business relation
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    // 📊 Poll relation
    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    // 📅 Event relation
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    // 🛒 Product relation
    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }

    // 👥 Group relation
    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public function category()
    {
        return $this->belongsTo(ReportCategory::class, 'report_cat_id');
    }
}
