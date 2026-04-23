<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class MigrateUserDeviceSetting extends Command
{
    protected $signature = 'migrate:user-device-setting';
    protected $description = 'Migrate old tbl_register users into new normalized system';


    public function handle()
    {
        $oldUsers = DB::table('tbl_register')->get();
        $oldUsersDevice = DB::table('tbl_mobilesetting')->get();
        // STEP 1: All valid user IDs
        $validUserIDs = DB::table('tbl_register')->pluck('id')->toArray();

        // STEP 2: Delete old device settings of users who do NOT exist now
        DB::table('tbl_mobilesetting')
            ->whereNotIn('userid', $validUserIDs)
            ->delete();

        $this->info("✔ Deleted all mobile setting rows that belong to deleted users.");


        foreach ($oldUsersDevice as $os) {

            // 🔒 Skip if already migrated
            if (DB::table('user_default_settings')
                ->where('user_id', $os->userid)
                ->exists()
            ) {
                $this->info("Skipping device setting for User ID {$os->userid}");
                continue;
            }


            // Insert into new table
            DB::table('user_default_settings')->insert([
                'user_id' => $os->userid,
                'address_visibility' => $os->showaddress,
                'profession_visibility' => $os->profession,
                'emergency_phone_visibility' => $os->showemerphone,
                'phone_visibility' => $os->showphone,
                'show_email' => $os->showmailid,

                // Module notifications
                'post_module_inapp_notification' => $os->copostmob,
                'post_module_email_notification' => $os->copostmail,

                'poll_module_inapp_notification' => $os->nfvotemob,
                'poll_module_email_notification' => $os->nfvotemail,

                'event_module_inapp_notification' => $os->nfeventmob,
                'event_module_email_notification' => $os->nfeventmail,

                'direct_message_module_inapp_notification' => $os->dmsgmob,
                'direct_message_module_email_notification' => $os->dmsgmail,

                'group_module_inapp_notification' => $os->ngcreatemob,
                'group_module_email_notification' => $os->ngcreatemail,

                'business_module_inapp_notification' => $os->crbusinesmob,
                'business_module_email_notification' => $os->crbusinessmail,

                'market_module_inapp_notification' => $os->sendmsgmarketmb,
                'market_module_email_notification' => $os->sendmsgmarketemail,

                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("🎯 Migration Completed Successfully!");

        $allUsers = DB::table('users')->get();

        foreach ($allUsers as $user) {
            $exists = DB::table('user_default_settings')
                ->where('user_id', $user->id)
                ->exists();

            if (!$exists) {
                DB::table('user_default_settings')->insert([
                    'user_id' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->info("✨ Created default settings for users without settings.");
        $this->info("🎯 FULL Migration Completed Successfully!");
    }
}
