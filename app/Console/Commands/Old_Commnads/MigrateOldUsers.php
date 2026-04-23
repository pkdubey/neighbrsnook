<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class MigrateOldUsers extends Command
{
    protected $signature = 'migrate:old-users';
    protected $description = 'Migrate old tbl_register users into new normalized system';


    public function handle()
    {
        $oldUsers = DB::table('tbl_register')->get();

        foreach ($oldUsers as $o) {

            /* ----------------------------------------------------------
                1) SKIP if already exists
            ---------------------------------------------------------- */
            if (DB::table('users')->where('id', $o->id)->exists()) {
                $this->info("Skipping User ID {$o->id}");
            } else {

                /* ----------------------------------------------------------
                    FIX GENDER
                ---------------------------------------------------------- */
                $gender = null;
                if ($o->gender) {
                    if ($o->gender == 1) {
                        $gender = 'male';
                    } elseif ($o->gender == 2) {
                        $gender = 'female';
                    } else {
                        $gender = 'other';
                    }
                }

                /* ----------------------------------------------------------
                    FIX DOB
                ---------------------------------------------------------- */
                $dob = null;
                if (!empty($o->dob)) {
                    try {
                        $dob = Carbon::parse($o->dob)->format("Y-m-d");
                    } catch (\Exception $e) {
                        $dob = date('Y-m-d', strtotime($o->dob));
                    }
                }

                /* ----------------------------------------------------------
                    FIX USERPIC → only filename
                ---------------------------------------------------------- */
                if ($o->userpic) {
                    $parts = explode("/", $o->userpic);
                    $filename = end($parts);            // get only filename
                    $userpic = "user_pic/" . $filename; // final required path
                } else {
                    $userpic = null;
                }


                /* ----------------------------------------------------------
                    FIX DOCUMENTS – convert everything into new JSON format
                ---------------------------------------------------------- */
                $passport       = $this->formatDoc($o->passport, "passport");
                $aadhar         = $this->formatDoc($o->aadhar, "aadhar");
                $voter_id       = $this->formatDoc($o->voterid, "voter_id");
                $driving_license = $this->formatDoc($o->driving_license, "driving_license");
                $rent_docs      = $this->formatRentDocs($o->rent_docs);


                /* ----------------------------------------------------------
                    INSERT USER
                ---------------------------------------------------------- */
                DB::table('users')->insert([
                    'id' => $o->id,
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

                    'neighborhood_id' => $o->neighborhood,
                    'latitude' => $this->fixLatLng($o->latitude),
                    'longitude' => $this->fixLatLng($o->longitude),

                    'address' => $o->address,

                    'country_id' => $o->countryid,
                    'state_id' => $o->stateid,
                    'city_id' => $o->cityname,
                    'pincode' => $o->pincode,
                    'gender' => $gender,

                    'emer_phone' => $o->emer_phone,

                    'passport' => $passport,
                    'aadhar' => $aadhar,
                    'voter_id' => $voter_id,
                    'driving_license' => $driving_license,
                    'rent_docs' => $rent_docs,

                    'firebase_token' => $o->firebase_token,
                    'user_updated_at' => $o->updatedate,
                    'created_at' => $o->createddate,
                    'updated_at' => $o->updatedate,

                    'digilocker_verified' => $o->digilocker_verified,
                    'digilocker_kyc_data' => $o->digilocker_kyc_data,
                    'is_salesperson' => $o->is_salesperson,
                ]);
            }

            /* ----------------------------------------------------------
                APPROVAL INSERT RULES
                Only if verified == 1
            ---------------------------------------------------------- */
            if ($o->verified == 1) {

                $verifiedBy = $this->mapVerifiedBy($o->verified_by);

                $verified_on = $o->verified_on;
                if (!$verified_on) $verified_on = now();

                if (!DB::table('approvals')->where('user_id', $o->id)->exists()) {

                    DB::table('approvals')->insert([
                        'user_id' => $o->id,
                        'name' => 1,
                        'dob' => 1,
                        'address' => 1,
                        'verified_by' => $verifiedBy,
                        'remarks' => $o->verified_remarks,
                        'created_at' => $verified_on,
                        'updated_at' => $verified_on,
                    ]);
                }
            }


            /* ----------------------------------------------------------
                AWAITING INSERT RULES
                IF await_status == 1 OR missmatch_status not empty
            ---------------------------------------------------------- */
            if ($o->await_status == 1 || !empty($o->missmatch_status)) {

                $flags = $this->mapAwaitFlags($o->missmatch_status);

                $awaitBy = $this->mapAwaitBy($o->await_by);

                $await_on = $o->await_on;
                if (!$await_on) $await_on = $o->createddate;
                if (!DB::table('awaitings')->where('user_id', $o->id)->exists()) {
                    DB::table('awaitings')->insert([
                        'user_id' => $o->id,
                        'name' => $flags['name'],
                        'dob' => $flags['dob'],                 // address_proof
                        'address' => $flags['address'],
                        'await_msg_id' => null,
                        'custom_msg' => $o->missmatch_remarks,
                        'await_by' => $awaitBy,
                        'created_at' => $await_on,
                        'updated_at' => $await_on,
                    ]);
                }
            }
        }

        $this->info("🎯 FULL Migration Completed Successfully!");
    }



    /* ----------------------------------------------------------
        HELPER: fix lat/lng
    ---------------------------------------------------------- */
    private function fixLatLng($v)
    {
        return ($v === "" || $v === null) ? null : $v;
    }


    /* ----------------------------------------------------------
        HELPER: Verified By Mapping
    ---------------------------------------------------------- */
    private function mapVerifiedBy($value)
    {
        if (!$value) return 1;

        $v = strtolower($value);

        if ($v == "10" || $v == "upali patnaik") return 7;
        if ($v == "11" || str_contains($v, "kanungo")) return 8;

        return 1;
    }


    /* ----------------------------------------------------------
        HELPER: Await By Mapping
    ---------------------------------------------------------- */
    private function mapAwaitBy($value)
    {
        if ($value == 10) return 7;
        if ($value == 11) return 8;
        if (!$value) return 1;
        return $value;
    }


    /* ----------------------------------------------------------
        HELPER: Await Flags Mapping
    ---------------------------------------------------------- */
    private function mapAwaitFlags($status)
    {
        $name = $dob = $address = 0;

        if (!$status) return compact('name', 'dob', 'address');

        $parts = explode(",", $status);

        foreach ($parts as $p) {
            $p = trim($p);

            if ($p == "name") $name = 1;
            if ($p == "address_proof") $dob = 1;
            if ($p == "address") $address = 1;
        }

        return compact('name', 'dob', 'address');
    }


    /* ----------------------------------------------------------
        HELPER: Convert document formats
    ---------------------------------------------------------- */
    private function formatDoc($value, $folder)
    {
        if (!$value) return null;

        $arr = @unserialize($value);
        if (!$arr || !is_array($arr)) return null;

        $front = isset($arr[0]) ? $this->onlyName($arr[0]) : null;
        $back  = isset($arr[1]) ? $this->onlyName($arr[1]) : null;

        if (!$front && !$back) return null;

        return json_encode([
            "front" => $front ? "documents/$folder/$front" : null,
            "back"  => $back  ? "documents/$folder/$back" : null,
        ]);
    }



    private function formatRentDocs($value)
    {
        if (!$value) return null;

        $arr = @unserialize($value);
        if (!$arr || !is_array($arr)) return null;

        $files = [];
        foreach ($arr as $file) {
            $files[] = "documents/rent_docs/" . $this->onlyName($file);
        }

        return json_encode($files);
    }


    /* ----------------------------------------------------------
        Extract only filename from path
    ---------------------------------------------------------- */
    private function onlyName($path)
    {
        $parts = explode("/", $path);
        return end($parts);
    }
}
