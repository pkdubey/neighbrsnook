<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class UserReachRequest extends Command
{
    protected $signature = 'migrate:user-reach-request';
    protected $description = 'Migrate old tbl_register users into new normalized system';


    public function handle()
    {
        $oldUsers = DB::table('tbl_register')->get();

        foreach ($oldUsers as $o) {

            $reqDefaultLat = 22.3511148;
            $reqDefaultLong = 78.6677428;

            $normalDefaultLat = 28.6139;
            $normalDefaultLong = 77.2090;

            if ($o->req_ndbstatus == 3) {

                // Request side mapping
                $address = $o->req_address ?: $o->address;
                $nbd_address = $o->req_nbd_address . " ---- Lat long Based Address Added ---" . $o->req_address;
                $area = $o->req_area ?: ($o->joinneighbrhood ?: $o->req_area);

                $city_id = $o->req_city ?: $o->cityname;
                $state_id = $o->req_state ?: $o->stateid;
                $country_id = $o->req_country ?: 100;
                $pincode = $o->req_pincode ?: $o->pincode;

                $latitude = (!empty($o->latitude) && $o->latitude != 0) ? $o->latitude : $reqDefaultLat;
                $longitude = (!empty($o->longitude) && $o->longitude != 0) ? $o->longitude : $reqDefaultLong;

                $reachout = 1;
                $autosearch = 0;

                $remarks = $o->req_ndbremarks ?: $o->remarks;

                $created_at = $o->createddate;
                $updated_at = $o->updatedate;
            } else {
                $address = $o->address;
                $latitude = (!empty($o->latitude) && $o->latitude != 0) ? $o->latitude : $normalDefaultLat;
                $longitude = (!empty($o->longitude) && $o->longitude != 0) ? $o->longitude : $normalDefaultLong;
                $nbd_address = $o->address;
                $area = $o->joinneighbrhood ?: $o->req_area;

                $city_id = $o->cityname;
                $state_id = $o->stateid;
                $country_id = 100;
                $pincode = $o->pincode;

                $reachout = 0;
                $autosearch = 1;

                $remarks = $o->remarks;
                $created_at = $o->createddate;
                $updated_at = $o->updatedate;
            }

            // 🔒 City FK check
            if (!DB::table('cities')->where('id', $city_id)->exists()) {
               $city_id = 143;
               $this->warn("Adding default reach request for User {$o->id} (Invalid city_id: {$city_id})");
            }

            // 🔒 State FK check
            if (!DB::table('states')->where('id', $state_id)->exists()) {
               $state_id = 8;
               $this->warn("Adding default reach request for User {$o->id} (Invalid state_id: {$state_id})");
            }



            DB::table('user_neighborhood_requests')->insert([
                'user_id' => $o->id,
                'address' => $nbd_address,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'nbd_address' => $nbd_address,
                'area' => $area,
                'city_id' => $city_id,
                'state_id' => $state_id,
                'country_id' => $country_id,
                'pincode' => $pincode,
                'reachout' => $reachout,
                'autosearch' => $autosearch,
                'remarks' => $remarks,
                'created_at' => $created_at,
                'updated_at' => $updated_at
            ]);
        }

        $this->info("🎯 FULL Migration Completed Successfully!");
    }
}
