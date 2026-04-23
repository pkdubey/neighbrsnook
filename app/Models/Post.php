<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;
use App\Traits\HidesDeactivatedUserData;
use App\Models\PostReport;

class Post extends Model
{
    use HidesDeactivatedUserData;

    protected static function booted(): void
    {
        static::addGlobalScope('hideBlockedUsersPosts', function (Builder $builder) {
            if (Auth::check()) {
                $authId = Auth::id();

                $blockedUserIds = \App\Models\UserBlock::where(function ($q) use ($authId) {
                    $q->where('blocker_id', $authId)
                        ->orWhere('blocked_id', $authId);
                })->get();

                $userIdsToHide = $blockedUserIds->map(function ($block) use ($authId) {
                    return $block->blocker_id == $authId ? $block->blocked_id : $block->blocker_id;
                })->unique()->toArray();

                if (!empty($userIdsToHide)) {
                    $builder->whereNotIn('user_id', $userIdsToHide);
                }
            }
        });
    }

    protected $fillable = [
        'user_id',
        'post_type_id',
        'message',
        'status',
        'updated_by',
        'remarks',
        'neighborhood_id',
        'created_at',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }
    
    public function postType()
    {
        return $this->belongsTo(PostType::class);
    }

    public function images()
    {
        return $this->hasMany(PostImage::class);
    }
    public function videos()
    {
        return $this->hasMany(PostVideo::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function interactions()
    {
        return $this->hasMany(PostInteraction::class);
    }

    public function favorites()
    {
        return $this->hasMany(PostFavorite::class);
    }

    public function isFavoritedBy($userId)
    {
        return $this->favorites()->where('user_id', $userId)->exists();
    }

    public function emojis()
    {
        return $this->hasMany(PostEmoji::class);
    }

    // protected static function booted()
    // {
    //     static::addGlobalScope('block_scope', function ($builder) {
    //         if (auth()->check()) {
    //             $userId = auth()->id();

    //             $blockedUserIds = \App\Models\UserBlock::where(function ($q) use ($userId) {
    //                 $q->where('blocker_id', $userId)
    //                     ->orWhere('blocked_id', $userId);
    //             })
    //                 ->selectRaw('CASE WHEN blocker_id = ? THEN blocked_id ELSE blocker_id END as user_id', [$userId])
    //                 ->pluck('user_id');

    //             $builder->whereNotIn('user_id', $blockedUserIds);
    //         }
    //     });
    // }
}
