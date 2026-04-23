<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MigrateWelcomeData extends Command
{
    protected $signature = 'migrate:welcome-data';
    protected $description = 'Migrate welcome data to normalized system';

    public function handle()
    {
        $welecome = DB::table('tbl_homelist')->where('type', 'Welcome')->get();

        foreach ($welecome as $we) {

            // 🔒 USER CHECK
            if (!DB::table('users')->where('id', $we->userid)->exists()) {
                $this->warn("Skipped Event {$we->id} (User missing)");
                continue;
            }

            if (!DB::table('neighborhoods')->where('id', $we->nbdnames)->exists()) {
                $this->warn("Skipped Event {$we->id} (Neihbourhood missing)");
                continue;
            }
            // nbdnames is id
            $neighbourhood = DB::table('neighborhoods')->find($we->nbdnames);

            $neighbour_name = $neighbourhood->name;

            $user = DB::table('users')->find($we->userid);

            $user_name = $user->name;

            $welcome_msg = $user_name . ' has joined ' . $neighbour_name;


            DB::table('welcomes')->insert([
                'user_id' => $we->userid,
                'welcome_msg' => $welcome_msg,
                'created_at' => $we->createon,
                'updated_at' => $we->createon,
            ]);
        }

        $wel_actions = DB::table('tbl_welcomelikes')->get();

        foreach ($wel_actions as $wea) {
            if (!DB::table('users')->where('id', $wea->userid)->exists()) {
                $this->warn("Skipped Event {$wea->id} (User missing)");
                continue;
            }

            if (!DB::table('users')->where('id', $wea->weluserid)->exists()) {
                $this->warn("Skipped Event {$wea->id} (User missing)");
                continue;
            }
            $welcome = DB::table('welcomes')
                ->where('user_id', $wea->weluserid)
                ->first();
            if ($welcome) {
                DB::table('welcome_actions')->insert([
                    'user_id'        => $wea->userid,
                    'welcome_id'     => $welcome->id, // ✅ correct
                    'like_status'    => $wea->likestatus,
                    'bookey_status'  => $wea->bokaystatus,
                    'created_at'     => $wea->createon,
                    'updated_at'     => $wea->updated_at ?? $wea->createon,
                ]);
            }
        }


        $this->info("🎯 Wlecome data FULLY MIGRATED");
    }
}
