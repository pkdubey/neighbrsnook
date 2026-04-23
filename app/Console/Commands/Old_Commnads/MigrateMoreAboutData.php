<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class MigrateMoreAboutData extends Command
{
    protected $signature = 'migrate:more-about';
    protected $description = 'Migrate more about user data';


    public function handle()
    {
        $oldUsers = DB::table('tbl_register')->get();

        foreach ($oldUsers as $o) {

            // Proffesion

            $proffesionstring = $o->nbrs_type ?? null;

            if (!$proffesionstring) {
                continue;
            }

            $proffesion_Ids = array_filter(array_map('trim', explode(',', $proffesionstring)));

            foreach ($proffesion_Ids as $proffesion_Id) {
                DB::table('user_profession')->insert([
                    'user_id'     => $o->id,
                    'profession_id' => $proffesion_Id,
                    'created_at'  => Carbon::now(),
                    'updated_at'  => Carbon::now(),
                ]);
            }

            // Intrest

            // Example: "43,14,52,40,31,12,53"
            $interestString = $o->intersttype ?? null;

            if (!$interestString) {
                continue;
            }

            // Convert CSV string → array
            $interestIds = array_filter(array_map('trim', explode(',', $interestString)));

            foreach ($interestIds as $interestId) {

                DB::table('user_intrest')->insert([
                    'user_id'     => $o->id,
                    'interest_id' => $interestId,
                    'created_at'  => Carbon::now(),
                    'updated_at'  => Carbon::now(),
                ]);
            }

            /* ----------------------------------------------------------
                MIGRATE REASONS  (old stored as "Safety, Quietness, Natural Beauty")
            ---------------------------------------------------------- */
            $reasonString = $o->reason ?? null;

            if ($reasonString) {

                // Convert comma separated reason names into array
                $reasonNames = array_filter(array_map('trim', explode(',', $reasonString)));

                // if (!$reasonNames) {
                //     continue;
                // }


                foreach ($reasonNames as $rName) {

                    // Find matching reason_id from reasons table
                    $reason = DB::table('reasons')
                        ->where('reason_name', $rName)
                        ->first();

                    if ($reason) {
                        DB::table('user_reason')->insert([
                            'user_id'     => $o->id,
                            'reason_id'   => $reason->id,
                            'created_at'  => Carbon::now(),
                            'updated_at'  => Carbon::now(),
                        ]);
                    }
                }
            }
        }

        $this->info("🎯 User Interests Migration Completed Successfully!");
    }
}
