<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MigrateDirectMessages extends Command
{
    protected $signature = 'migrate:direct-messages';
    protected $description = 'Migrate old direct messages to new normalized table';

    public function handle()
    {
        $rows = DB::table('tbl_userdirectmsg')->get();

        foreach ($rows as $row) {


            if (
                !DB::table('users')->where('id', $row->from_user)->exists() ||
                !DB::table('users')->where('id', $row->to_user)->exists()
            ) {
                continue;
            }


            $messages = json_decode($row->usermsg, true);

            if (!$messages) {
                continue;
            }

            if (isset($messages['message'])) {
                $messages = [$messages];
            }

            foreach ($messages as $msg) {

                if (empty($msg['message'])) {
                    continue;
                }

                $createdAt = !empty($msg['dttime'])
                    ? Carbon::parse($msg['dttime'])
                    : Carbon::parse($row->createon);

                DB::table('direct_messages')->insert([
                    'from_user_id' => $row->from_user,
                    'to_user_id'   => $row->to_user,
                    'message'      => $msg['message'],
                    'is_deleted_by_sender'   => !empty($msg['delete_from']) ? 1 : 0,
                    'is_deleted_by_receiver' => !empty($msg['delete_to']) ? 1 : 0,
                    'created_at'   => $createdAt,
                    'updated_at'   => $createdAt,
                ]);
            }
        }

        $this->info('🎯 Direct Messages migrated successfully');
    }
}
