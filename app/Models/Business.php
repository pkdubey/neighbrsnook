<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Traits\HidesDeactivatedUserData;
use App\Models\PostReport;
class Business extends Model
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
        'user_id',
        'name',
        'neighborhood_id',
        'tag_line',
        'category_id',
        'description',
        'image_url',
        'image_size',
        'from_time',
        'to_time',
        'weekly_off',
        'doc_type',
        'upload_document',
        'address_line1',
        'address_line2',
        'country_id',
        'state_id',
        'city_id',
        'pincode',
        'website',
        'email',
        'mobile',
        'telephone',
        'status',
        'active_status',
        'approved_on',
        'remark',
        'approved_by',
        'updated_status',
        'awaited_by',
        'created_at',
    ];

    protected $casts = [
        'status' => 'boolean', // ✅ cast added
        'active_status' => 'boolean', // ✅ cast added
        'rejected' => 'boolean',
        'updated_status' => 'boolean',
    ];
    // 🔁 Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(BusinessCategory::class, 'category_id');
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function reviews()
    {
        return $this->hasMany(BusinessReview::class);
    }

    public function ratings()
    {
        return $this->hasMany(BusinessRating::class);
    }

    public function weeklyOffs()
    {
        return $this->hasMany(BusinessWeeklyOff::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function media()
    {
        return $this->hasMany(BusinessMedia::class, 'biz_id');
    }

    public function documents()
    {
        return $this->hasMany(BusinessDocument::class, 'biz_id');
    }

    public function favourites()
    {
        return $this->hasMany(BusinessFavourite::class);
    }

    public function favorites()
    {
        return $this->hasMany(BusinessFavourite::class);
    }

    public function postReports()
    {
        return $this->hasMany(PostReport::class, 'business_id');
    }

	public function verifiedBy()
    {
        return $this->belongsTo(Admin::class, 'approved_by', 'id');
    }
}
