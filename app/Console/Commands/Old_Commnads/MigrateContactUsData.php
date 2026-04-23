<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class MigrateContactUsData extends Command
{
    protected $signature = 'migrate:contact-us';
    protected $description = 'Migrate contact us to normalized system';


    public function handle()
    {
        $oldContact = DB::table('tbl_contactus')->get();
        DB::table('contact_us')->truncate();
        $this->info("Contact us table truncated succesfully");

        foreach ($oldContact as $oc) {
            DB::table('contact_us')->insert([
                'user_id' => $oc->userid,
                'phone_no' => $oc->phoneno,
                'email' => $oc->emailid,
                'message' => $oc->textmessage,
                'status' => $oc->status,
                'remarks' => $oc->remarks,
                'processed_on' => $oc->process_on,
                'created_at' => $oc->createon,
                'updated_at' => $oc->createon,
            ]);
        }

        $this->info("🎯 FULL Migration Completed Successfully!");
    }
}
