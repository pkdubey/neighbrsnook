<?php

namespace App\Traits;

use App\Models\UserDeactivation;
use App\Models\UserDeletionRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

trait HidesDeactivatedUserData
{
    protected static function bootHidesDeactivatedUserData(): void
    {
        static::addGlobalScope('hideDeactivatedUsersData', function (Builder $builder) {
            // Only apply this scope to models that have a user_id column
            if (Auth::check() && in_array('user_id', $builder->getModel()->getFillable())) {
                $deactivatedUserIds = UserDeactivation::where(function($query) {
                    $query->whereNull('reactivated_at')
                          ->orWhere('reactivated_at', '>', now());
                })
                ->pluck('user_id')
                ->toArray();

                $deletionUserIds = UserDeletionRequest::whereNull('cancelled_at')
                    ->whereNull('deleted_at')
                    ->pluck('user_id')
                    ->toArray();

                $hiddenUserIds = array_unique(array_merge($deactivatedUserIds, $deletionUserIds));

                if (!empty($hiddenUserIds)) {
                    $builder->whereNotIn('user_id', $hiddenUserIds);
                }
            }
        });
    }
}