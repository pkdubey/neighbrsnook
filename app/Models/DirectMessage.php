<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Models\UserBlock;
use App\Traits\HidesDeactivatedUserData;
use App\Models\DirectMessageMedia;

class DirectMessage extends Model
{

    // use HidesDeactivatedUserData;
    protected static function booted(): void
    {
        static::addGlobalScope('hideBlockedUserMessages', function (Builder $builder) {
            if (Auth::check()) {
                $authId = Auth::id();

                $blockedUserIds = UserBlock::where('blocker_id', $authId)
                    ->orWhere('blocked_id', $authId)
                    ->get()
                    ->map(function ($block) use ($authId) {
                        return $block->blocker_id == $authId ? $block->blocked_id : $block->blocker_id;
                    })
                    ->unique()
                    ->toArray();

                $deactivatedUserIds = \App\Models\UserDeactivation::pluck('user_id')->toArray();
                $deletedUserIds = \App\Models\UserDeletionRequest::whereNull('cancelled_at')
                    ->whereNull('deleted_at')
                    ->pluck('user_id')->toArray();

                $restrictedUserIds = array_unique(array_merge($blockedUserIds, $deactivatedUserIds, $deletedUserIds));

                if (!empty($restrictedUserIds)) {
                    $builder->whereNotIn('from_user_id', $restrictedUserIds)
                        ->whereNotIn('to_user_id', $restrictedUserIds);
                }
            }
        });
    }

    protected $fillable = [
        'from_user_id',
        'to_user_id',
        'message',
        'message_type',
        'is_deleted_by_sender',
        'is_deleted_by_receiver',
    ];

    // Sender
    public function sender()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    // Receiver
    public function receiver()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function media(){
        return $this->hasMany(DirectMessageMedia::class, 'message_id', 'id');
    }


}
