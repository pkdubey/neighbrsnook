<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Traits\HidesDeactivatedUserData;
use App\Models\PostReport;

class MarketplaceProduct extends Model
{
    use HidesDeactivatedUserData;
    protected static function booted(): void
    {
        static::addGlobalScope('hideBlockedUsersPosts', function (Builder $builder) {
            if (Auth::check()) {
                $authId = Auth::id();

                // Get both: whom I blocked and who blocked me
                $blockedUserIds = \App\Models\UserBlock::where(function ($q) use ($authId) {
                    $q->where('blocker_id', $authId)
                        ->orWhere('blocked_id', $authId);
                })->get();

                // Extract all user IDs involved (excluding self)
                $userIdsToHide = $blockedUserIds->map(function ($block) use ($authId) {
                    return $block->blocker_id == $authId ? $block->blocked_id : $block->blocker_id;
                })->unique()->toArray();

                if (!empty($userIdsToHide)) {
                    $builder->whereNotIn('user_id', $userIdsToHide);
                }
            }
        });
    }
    protected $table = 'marketplace_products';

    protected $fillable = [
        'user_id',
        'neighborhood_id',
        'p_title',
        'p_description',
        'p_quantity',
        'sale_type',
        'sale_price',
        'brand_name',
        'cat_id',
        'p_status'
    ];

    protected $casts = [
        'p_status' => 'boolean',
        'sale_status' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function category()
    {
        return $this->belongsTo(MarketplaceCategory::class, 'cat_id');
    }

    public function images()
    {
        return $this->hasMany(MarketplaceProductImage::class, 'product_id');
    }

    public function chats()
    {
        return $this->hasMany(MarketplaceProductChat::class, 'product_id');
    }

    public function wishlist()
    {
        return $this->hasMany(MarketplaceWishlist::class, 'product_id');
    }

    public function postReports()
    {
        return $this->hasMany(PostReport::class, 'product_id');
    }
}
