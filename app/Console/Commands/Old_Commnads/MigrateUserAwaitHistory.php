<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MigrateUserAwaitHistory extends Command
{
    protected $signature = 'migrate:await-history';
    protected $description = 'Migrate user await history to normalized system';

    public function handle()
    {
        $history = DB::table('awaited_msg_history')->get();

        foreach ($history as $h) {

            // 🔒 USER CHECK
            if (!DB::table('users')->where('id', $h->userid)->exists()) {
                $this->warn("Skipped Event {$h->id} (User missing)");
                continue;
            }

            if($h->sent_by ==  10){
                $a_by = 7;
            }else if($h->sent_by ==  11){
                $a_by = 8;
            }else{
                $a_by = 1;
            }

            DB::table('await_history')->insert([
                'user_id' => $h->userid,
                'awaited_by' => $a_by,
                'custom_msg' => $h->messages_sent,
                'created_at' => $h->sent_on,
                'updated_at' => $h->sent_on,
            ]);

           
        }

        $this->info("🎯 Await History FULLY MIGRATED");
    }
}
