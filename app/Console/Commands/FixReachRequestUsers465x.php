<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FixReachRequestUsers465x extends Command
{
    protected $signature = 'fix:reach-request-465x';
    protected $description = 'Insert users + reach requests safely using AUTO JWT IDs (NO ID CLASH)';

    public function handle()
    {
        $tblRegisterIds = [4659, 4660];

        $oldUsers = DB::table('tbl_register')
            ->whereIn('id', $tblRegisterIds)
            ->get();

        foreach ($oldUsers as $o) {

            /* -----------------------------------------
               SKIP IF USER ALREADY EXISTS (EMAIL / PHONE)
            ----------------------------------------- */
            $existingUser = DB::table('users')
                ->where('email', $o->emailid)
                ->orWhere('phone_no', $o->phoneno)
                ->first();

            if ($existingUser) {
                $userId = $existingUser->id;
                $this->info("⏭ User exists | JWT user_id {$userId}");
            } else {

                /* -----------------------------------------
                   FIX GENDER
                ----------------------------------------- */
                $gender = null;
                if ($o->gender == 1) $gender = 'male';
                elseif ($o->gender == 2) $gender = 'female';
                elseif ($o->gender) $gender = 'other';

                /* -----------------------------------------
                   FIX DOB
                ----------------------------------------- */
                $dob = null;
                if (!empty($o->dob)) {
                    try {
                        $dob = Carbon::parse($o->dob)->format('Y-m-d');
                    } catch (\Exception $e) {
                        $dob = null;
                    }
                }

                /* -----------------------------------------
                   FIX USER PIC
                ----------------------------------------- */
                $userpic = null;
                if ($o->userpic) {
                    $userpic = 'user_pic/' . basename($o->userpic);
                }

                /* -----------------------------------------
                   INSERT USER (AUTO ID)
                ----------------------------------------- */
                $userId = DB::table('users')->insertGetId([
                    'name' => $o->name,
                    'first_name' => $o->name,
                    'last_name' => '',
                    'email' => $o->emailid,
                    'phone_no' => $o->phoneno,
                    'password' => $o->enc_pwd,

                    'terms' => ($o->terms == 1 ? 1 : 0),
                    'status' => $o->status,
                    'restricted' => 0,
                    'verified' => $o->verified,
                    'hold_status' => 0,
                    'unverified' => $o->await_status,
                    'rejected' => 0,

                    'first_step' => 1,
                    'first_step_at' => $o->createddate,
                    'second_step' => $o->second_step_status ?? 0,
                    'third_step' => $o->third_step_status ?? 0,

                    'popup_verified_status' => $o->popup_verified_status,
                    'remarks' => $o->remarks,

                    'userpic' => $userpic,
                    'dob' => $dob,
                    'gender' => $gender,

                    'address' => $o->address,
                    'country_id' => $o->countryid,
                    'state_id' => $o->stateid,
                    'city_id' => $o->cityname,
                    'pincode' => $o->pincode,

                    'latitude' => $o->latitude ?: 0,
                    'longitude' => $o->longitude ?: 0,

                    'firebase_token' => $o->firebase_token,

                    'created_at' => $o->createddate,
                    'updated_at' => $o->updatedate,
                ]);

                $this->info("✅ User inserted | JWT user_id {$userId}");
            }

            /* -----------------------------------------
               SKIP IF REACH REQUEST EXISTS
            ----------------------------------------- */
            if (DB::table('user_neighborhood_requests')
                ->where('user_id', $userId)
                ->exists()) {

                $this->info("⏭ Reach request exists | user_id {$userId}");
                continue;
            }

            /* -----------------------------------------
               BUILD REACH REQUEST
            ----------------------------------------- */
            $defaultLat = 28.6139;
            $defaultLng = 77.2090;

            $latitude  = ($o->latitude && $o->latitude != 0) ? $o->latitude : $defaultLat;
            $longitude = ($o->longitude && $o->longitude != 0) ? $o->longitude : $defaultLng;

            $city_id  = DB::table('cities')->where('id', $o->cityname)->exists() ? $o->cityname : 143;
            $state_id = DB::table('states')->where('id', $o->stateid)->exists() ? $o->stateid : 8;

            DB::table('user_neighborhood_requests')->insert([
                'user_id'     => $userId, // ✅ JWT AUTO ID
                'address'     => $o->address,
                'nbd_address' => $o->address,
                'area'        => $o->joinneighbrhood,
                'latitude'    => $latitude,
                'longitude'   => $longitude,
                'city_id'     => $city_id,
                'state_id'    => $state_id,
                'country_id'  => 100,
                'pincode'     => $o->pincode,
                'reachout'    => 0,
                'autosearch'  => 1,
                'remarks'     => $o->remarks,
                'created_at'  => $o->createddate,
                'updated_at'  => $o->updatedate,
            ]);

            $this->info("🎯 Reach request inserted | user_id {$userId}");
        }

        $this->info("🔥 ALL USERS & REQUESTS MIGRATED SAFELY");
    }
}
