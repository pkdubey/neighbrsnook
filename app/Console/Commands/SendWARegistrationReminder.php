<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use App\Jobs\SendRegistrationWAJob;
use App\Models\WhatsappUserStatus;
use App\Models\WhatsAppBlocked;

class SendWARegistrationReminder extends Command
{
    protected $signature = 'reminder:WA';
    protected $description = 'Send whatsapp reminder based on registration step';

    public function handle()
    {
        Log::info('🚀 Registration WA reminder cron started');

        $now = Carbon::now();
        $currentTime = $now->format('H:i');

        // ⏰ Time window check (10 AM – 10 PM)
        if ($currentTime < '10:00' || $currentTime > '22:00') {
            Log::info('⏰ Outside allowed time window');
            return;
        }

        $intervals = [
            1,                  // testing
            4 * 24 * 60,
            10 * 24 * 60,
            20 * 24 * 60,
        ];

        $blockedNumbers = WhatsAppBlocked::pluck('number')->toArray();

        // ✅ Eager loading to prevent N+1
        $users = User::with('whatsappUserStatus')
            ->where('status', 1)
            ->whereNotIn('phone_no', $blockedNumbers)
            ->whereDoesntHave('activeReachoutRequest')
            ->where(function ($q) {
                $q->where(function ($q1) {
                    $q1->where('first_step', 1)
                       ->where('second_step', 0);
                })
                ->orWhere(function ($q2) {
                    $q2->where('second_step', 1)
                       ->where('third_step', 0)
                       ->where('city_id', 143);
                });
            })
            ->get();

            // dd($users);
        // $users = User::with('whatsappUserStatus')
        //     ->where('id', 1005)
        //     ->get();
        if ($users->isEmpty()) {
            Log::info('❌ No users found');
            return;
        }

     

        $delaySeconds = 0;

        foreach ($users as $user) {
            // dd($user->whatsappUserStatus->last_template_sent);
            try {

                $baseTime = null;


                $template_1 = 'reg_rem_msg';
                $template_2 = 'reg_rem_msg_2';

                $waTemplate = $template_1;

             

                if ($status = $user->whatsappUserStatus) {

                    $last = $status->last_template_sent;

                    if ($last === $template_1) {
                        $waTemplate = $template_2;
                    } else {
                        $waTemplate = $template_1;
                    }
                }
                // dd($waTemplate);

                // 🔹 STEP LOGIC
                if ($user->first_step && !$user->second_step) {
                    $baseTime = $user->first_step_at;
                    $waTemplate = $waTemplate;
                } elseif ($user->second_step && !$user->third_step) {
                    $baseTime = $user->second_step_at;
                    $waTemplate = $waTemplate;
                }

                if (!$baseTime) {
                    continue;
                }

                $created = Carbon::parse($baseTime);

                // ❌ Skip users older than 40 days (based on step time)
                if ($created->diffInDays($now) > 40) {
                    continue;
                }

                // ✅ Safe last reminder logic
                $status = $user->whatsappUserStatus
                    ?? WhatsappUserStatus::create([
                        'user_id' => $user->id,
                        'whatsapp_opt_out' => 0
                    ]);

                $lastReminder = $status->last_sent_at
                    ? Carbon::parse($status->last_sent_at)
                    : ($user->last_reminder_sent_at
                        ? Carbon::parse($user->last_reminder_sent_at)
                        : null);

                $shouldSend = false;

                foreach ($intervals as $minutes) {
                    $reminderTime = $created->copy()->addMinutes($minutes);

                    if (
                        $now->greaterThanOrEqualTo($reminderTime) &&
                        (!$lastReminder || $lastReminder->lt($reminderTime))
                    ) {
                        $shouldSend = true;
                        break;
                    }
                }

                if (!$shouldSend) {
                    continue;
                }

                // ❌ Respect opt-out / paused logic
                if (!$status->canSendMessage()) {
                    continue;
                }

                // 📲 Cutoff logic
                $waCutoff = Carbon::parse('2026-02-03 18:45:04');

                if ($user->created_at->lte($waCutoff)) {
                    continue;
                }

                // $cacheKey = 'wa_sent_user_' . $user->id . '_' . $waTemplate;

                // if (cache()->has($cacheKey)) {
                //     continue;
                // }

                // cache()->put($cacheKey, true, now()->addMinutes(30));

                // SendRegistrationWAJob::dispatch(
                //     $user->name,
                //     $user->phone_no,
                //     $waTemplate
                // )->delay(now()->addSeconds($delaySeconds));

                // Log::info('📤 WhatsApp queued', [
                //     'user_id' => $user->id,
                //     'phone' => $user->phone_no,
                //     'template' => $waTemplate,
                //     'delay_seconds' => $delaySeconds,
                // ]);

                // ✅ Update status properly
                $status->update([
                    'last_sent_at' => now(),
                    'last_template_sent' => $waTemplate,
                ]);

                $delaySeconds += 120;
            } catch (\Throwable $e) {
                Log::error('❌ Reminder WA failed for user', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        Log::info('🎯 Registration WA reminder cron completed');
    }
}
