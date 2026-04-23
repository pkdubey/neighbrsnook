<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Traits\HidesDeactivatedUserData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\PostReport;

class Poll extends Model
{
    use HidesDeactivatedUserData, HasFactory;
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
    use HasFactory;

    protected $fillable = [
        'title',
        'neighborhood_id',
        'question',
        'start_date',
        'end_date',
        'status',
        'user_id',
        'created_at'

    ];

    protected $casts = [
        'status' => 'bollean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];


    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Poll.php (Poll model)
    public function favourites()
    {
        return $this->hasMany(PollFavourite::class);
    }

    public function favorites()
    {
         return $this->hasMany(PollFavourite::class);
    }


    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function options()
    {
        return $this->hasMany(PollOption::class);
    }

    public function votes()
    {
        return $this->hasMany(PollVote::class);
    }

    public function postReports()
    {
        return $this->hasMany(PostReport::class, 'poll_id');
    }
}
