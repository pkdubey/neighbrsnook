<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDeactivation;
use App\Models\UserDeletionRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UserCleanupService
{

    public function handleReactivation()
    {
        $users = UserDeactivation::whereNull('reactivated_at')->get();

        foreach ($users as $deactivation) {
            $reactivateAt = Carbon::parse($deactivation->deactivated_at)->addDays($deactivation->allow_days);

            if (now()->gte($reactivateAt)) {
                DB::beginTransaction();
                try {
                    $deactivation->delete(); // ✅ Direct delete kar diya
                    Log::info("UserDeactivation entry deleted for user ID {$deactivation->user_id} after auto-reactivation.");
                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error("Failed to delete UserDeactivation for user ID {$deactivation->user_id}: " . $e->getMessage());
                }
            }
        }
    }



    public function handleDeletion()
    {
        $requests = UserDeletionRequest::whereNull('deleted_at')
            ->whereNull('cancelled_at')
            ->where('deletion_scheduled_at', '<=', now())
            ->get();

        foreach ($requests as $request) {
            DB::beginTransaction();
            try {
                $userId = $request->user_id;

                // 1. Mark as deleted in request table
                $request->update(['deleted_at' => now()]);

                // 2. Delete user (optional: use softDelete if needed)
                User::where('id', $userId)->delete();

                Log::info("User ID $userId permanently deleted.");
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error("Deletion failed for user ID {$request->user_id}: " . $e->getMessage());
            }
        }
    }
}
