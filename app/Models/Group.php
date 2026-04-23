<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Traits\HidesDeactivatedUserData;
use App\Models\PostReport;

class Group extends Model
{
    use HasFactory, HidesDeactivatedUserData;
    protected static function booted(): void
    {
        parent::booted();
        static::deleting(function ($group) {
            $group->chats()->delete();
            $group->members()->delete();
            $group->favourites()->delete();
        });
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

    use HasFactory;

    protected $table = 'groups';

    protected $fillable = [
        'name',
        'image',
        'description',
        'neighborhood_id',
        'join_type',
        'status',
        'remarks',
        'user_id',
        'updated_by',
        'created_at',
    ];


    // Relationships

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

     public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function chats()
    {
        return $this->hasMany(GroupChat::class);
    }

    public function members()
    {
        return $this->hasMany(GroupUser::class);
    }

    public function favourites()
    {
        return $this->hasMany(GroupFavourite::class);
    }

    public function favorites()
    {
        return $this->hasMany(GroupFavourite::class);
    }


    // Group.php model me:


    protected $casts = [
        'status' => 'boolean', // ✅ cast added
    ];
}
