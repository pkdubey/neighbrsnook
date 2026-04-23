<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;


class MigrateCurrentLocation extends Command
{
    protected $signature = 'migrate:user-current-location';
    protected $description = 'Migrate old tbl_register users into new normalized system';


    public function handle()
    {
        $oldUsersLocation = DB::table('user_api_location')->get();

        foreach ($oldUsersLocation as $ol) {

              // 🔒 Skip if already migrated
            if (DB::table('user_current_locations')
                ->where('user_id', $ol->userid)
                ->exists()
            ) {
                $this->info("Skipping user-current-location for User ID {$ol->userid}");
                continue;
            }


            DB::table('user_current_locations')->insert([
                'user_id' => $ol->userid,
                'latitude' => $ol->latitude,
                'longitude' => $ol->longitude,
                'address' => $ol->address,
                'area' => $ol->area_name,
                'city_id' => $ol->city_id,
                'state_id' => $ol->state_id,
                'country_id' => $ol->country_id,
                'pincode' => $ol->pincode,
                'created_at' => $ol->created_at,
                'updated_at' => $ol->updated_at
            ]);
        }

        $this->info("🎯 FULL Migration Completed Successfully!");
    }
}
