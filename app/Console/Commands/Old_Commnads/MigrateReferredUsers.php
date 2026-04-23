<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class MigrateReferredUsers extends Command
{
    protected $signature = 'migrate:referal-users';
    protected $description = 'Migrate old tbl_register first users into new normalized system then run this migration';


    public function handle()
    {
        $oldUsers = DB::table('tbl_register')
            ->whereNotNull('referred_by_user_id')
            ->get();
        foreach ($oldUsers as $o) {
            DB::table('users')
                ->where('id', $o->id)
                ->update([
                    'referred_status' => 1,
                ]);
        }
        $this->info("🎯 Udation Completed Successfully in User Table!");

        $refferdusers = DB::table('tbl_referrals')->get();



        foreach ($refferdusers as $rf) {
            if (DB::table('referrals')
                ->where('referrer_user_id', $rf->referrer_user_id)
                ->where('referred_user_id', $rf->referred_user_id)
                ->exists()
            ) {
                $this->info(
                    "Skipping: Referrer {$rf->referrer_user_id} → Referred {$rf->referred_user_id}"
                );
                continue;
            }

            DB::table('referrals')->insert([
                'referrer_user_id' => $rf->referrer_user_id,
                'referred_user_id' => $rf->referred_user_id,
                'neighbourhood_id' => $rf->neighbourhood_id,
                'referral_code' => $rf->referral_code,
                'referred_name' => $rf->referred_name,
                'referred_phone' => $rf->referred_phone,
                'referred_email' => $rf->referred_email,
                'remarks' => $rf->remarks,
                'status' => $rf->status,
                'referred_at' => $rf->referred_at,
                'completed_at' => $rf->completed_at,
                'created_at' => $rf->created_at,
                'updated_at' => $rf->updated_at,
                //                 'rejection_reason' => $rf->referrer_user_id,
                //                        'rejected_at' => $rf->referrer_user_id,
                // 'expired_at' => $rf->referrer_user_id,
            ]);
        }

        $transferd = DB::table('referrals')->WhereNotNull('referred_user_id')
            ->get();


        foreach ($transferd as $t) {

            DB::table('approvals')
                ->where('user_id', $t->referred_user_id)
                ->update([
                    'referal_approval_id' => $t->id,
                ]);
        }
        $this->info("🎯 Upation Completed Successfully in Approval Table!");
    }
}
