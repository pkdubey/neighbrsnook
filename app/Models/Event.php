<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Traits\HidesDeactivatedUserData;
use App\Models\PostReport;

class Event extends Model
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


    protected $fillable = [
        'title',
        'neighborhood_id',
        'event_date',
        'event_end_date',
        'event_start_time',
        'event_end_time',
        'cover_image',
        'event_detail',
        'address_line_one',
        'address_line_two',
        'status',
        'user_id',
        'date_long',
        'created_at',
        'is_private'
    ];

    public function Neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function User()
    {
        return $this->belongsTo(User::class);
    }

    public function Joins()
    {
        return $this->hasMany(EventJoin::class);
    }

    public function Likes()
    {
        return $this->hasMany(EventLike::class);
    }

    public function Images()
    {
        return $this->hasMany(EventImage::class);
    }

    public function Comments()
    {
        return $this->hasMany(EventComment::class);
    }

    public function favourites()
    {
        return $this->hasMany(EventFavourite::class);
    }
    public function favorites()
    {
        return $this->hasMany(EventFavourite::class);
    }


    public function postReports()
    {
        return $this->hasMany(PostReport::class, 'event_id');
    }

    protected $casts = [
        'status' => 'boolean',
        'is_private' => 'boolean',
    ];

    /**
     * Get total size of all event images in bytes
     * 
     * @return int
     */
    public function getTotalImagesSizeAttribute()
    {
        return $this->images->sum(function ($image) {
            return $image->file_size;
        });
    }

    /**
     * Get human-readable total images size
     * 
     * @return string
     */
    public function getFormattedTotalImagesSizeAttribute()
    {
        // 1️⃣ Agar withSum se aaya ho
        if (!empty($this->total_images_size)) {
            $totalBytes = $this->total_images_size;
        }
        // 2️⃣ Fallback: filesystem se calculate
        elseif ($this->relationLoaded('Images')) {
            $totalBytes = 0;
            foreach ($this->Images as $image) {
                if ($image->image_url && \Storage::disk('public')->exists($image->image_url)) {
                    $totalBytes += \Storage::disk('public')->size($image->image_url);
                }
            }
        } else {
            return 'N/A';
        }

        if ($totalBytes <= 0) return '0 MB';

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $base = log($totalBytes, 1024);
        $index = floor($base);

        return round(pow(1024, $base - $index), 2) . ' ' . $units[$index];
    }
}
