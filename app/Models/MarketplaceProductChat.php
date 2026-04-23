<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder; // Correct Builder import
use Illuminate\Support\Facades\Auth;
use App\Traits\HidesDeactivatedUserData;

class MarketplaceProductChat extends Model
{
    // use HidesDeactivatedUserData;

    protected static function booted(): void
    {
        static::addGlobalScope('hideDeactivatedDeletedOrBlockedUsers', function (Builder $builder) {
            if (Auth::check()) {
                $authId = Auth::id();

                // Blocked users
                $blockedUserIds = \App\Models\UserBlock::where(function ($q) use ($authId) {
                    $q->where('blocker_id', $authId)
                      ->orWhere('blocked_id', $authId);
                })->get()->map(function ($block) use ($authId) {
                    return $block->blocker_id == $authId ? $block->blocked_id : $block->blocker_id;
                })->unique()->toArray();

                // Deactivated users
                $deactivatedUserIds = \App\Models\UserDeactivation::pluck('user_id')->toArray();

                // Deleted users (with no cancel and not yet deleted)
                $deletedUserIds = \App\Models\UserDeletionRequest::whereNull('cancelled_at')
                    ->whereNull('deleted_at')
                    ->pluck('user_id')->toArray();

                // Merge all restricted users
                $restrictedUserIds = array_unique(array_merge(
                    $blockedUserIds,
                    $deactivatedUserIds,
                    $deletedUserIds
                ));

                if (!empty($restrictedUserIds)) {
                    $builder->whereNotIn('seller_id', $restrictedUserIds)
                            ->whereNotIn('buyer_id', $restrictedUserIds);
                }
            }
        });
    }

    protected $table = 'marketplace_product_chats';

    protected $fillable = [
        'product_id',
        'seller_id',
        'buyer_id',
        'message',
        'sent_by',
        'read_status',
    ];

    protected $casts = [
        'read_status'=> 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
}