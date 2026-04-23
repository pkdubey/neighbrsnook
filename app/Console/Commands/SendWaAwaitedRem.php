<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;
use App\Jobs\SendAwaitedWAJob;
use App\Models\WhatsappUserStatus;
use App\Models\WhatsAppBlocked;

class SendWaAwaitedRem extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-wa-awaited-rem';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Log::info('🚀 Awaited WA reminder cron started');


        $now = Carbon::now();
        $currentTime = $now->format('H:i');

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

        $users = User::where('unverified', 1)
            ->with('awaiting')
            ->whereNotIn('phone_no', $blockedNumbers)
            ->whereHas('awaiting')
            ->where('id', 1107)
            ->get();

        // dd($users);
        if ($users->isEmpty()) {
            Log::info('❌ No users found');
            return;
        }

        $delaySeconds = 0;

        foreach ($users as $user) {

            try {

                $await = $user->awaiting;

                if (!$await) {
                    continue;
                }

                $baseTime = $await->created_at;

                $created = Carbon::parse($baseTime);

                if ($created->diffInDays($now) > 40) {
                    continue;
                }

                $status = $user->whatsappUserStatus
                    ?? WhatsappUserStatus::create([
                        'user_id' => $user->id,
                        'whatsapp_opt_out' => 0
                    ]);

                $lastReminder = $status->last_sent_at
                    ? Carbon::parse($status->last_sent_at)
                    : null;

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



                $title = null;
                $msg = null;

                if ($await->dob) { // dob column = address proof
                    $title = "address proof document";
                    $msg   = $await->custom_msg;
                }else{
                    $this->info("🎯 Not Address proof Await!");
                    continue;
                }

                // if ($await->name) {

                //     $title = "name details";
                //     $msg   = "your name on the uploaded ID document does not match the name entered during registration.";
                // } elseif ($await->dob) { // dob column = address proof

                //     $title = "address proof document";
                //     $msg   = "your address on the uploaded document does not match the neighbourhood you selected.";
                // } elseif ($await->address) {

                //     $title = "address details";
                //     $msg   = "the address entered during registration does not match the address on your uploaded document.";
                // }

                // dd($msg);

                if (!$title) {
                      $this->info("🎯 Not title");
                    continue;
                }

                if (!$msg) {
                      $this->info("🎯 Not msg");
                    continue;
                }

                if (!$shouldSend) {
                     $this->info("🎯 Not shouldSend");
                    continue;
                }

                // ❌ opt-out / failed users skip
                if (!$status->canSendMessage()) {
                    continue;
                }

                $template = 'awaited_temp_ver_1';

            if ($status->last_template_sent === $template) {
                $this->info("🎯 Same template already sent");
                continue;
            }


                $name = $user->name;
                $phone_no = $user->phone_no;
              

                // SendAwaitedWAJob::dispatch(
                //     $name,           // {{1}}
                //     $phone_no,
                //     $template,
                //     $msg,    // {{2}}
                //     $title                 // {{3}}
                // )->delay(now()->addSeconds($delaySeconds));

                // $this->info("🎯 Message Sent");

                // Log::info('📤 Awaited WhatsApp queued', [
                //     'user_id' => $user->id,
                //     'phone' => $user->phone_no
                // ]);

                // $status->update([
                //     'last_sent_at' => now(),
                //     'last_template_sent' => $template
                // ]);

                $delaySeconds += 120;
            } catch (\Throwable $e) {

                Log::error('❌ Awaited WA failed', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage()
                ]);
            }
        }

        Log::info('🎯 Awaited WA reminder cron completed');
    }
}
