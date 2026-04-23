<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MigrateEventModule extends Command
{
    protected $signature = 'migrate:event-data';
    protected $description = 'Migrate event data to normalized system';

    public function handle()
    {
        $events = DB::table('tbl_event')->get();

        foreach ($events as $ed) {

            // 🔒 USER CHECK
            if (!DB::table('users')->where('id', $ed->created_by)->exists()) {
                $this->warn("Skipped Event {$ed->e_id} (User missing)");
                continue;
            }

            // STATUS FIX
            $status = ($ed->status == 2) ? 0 : $ed->status;

            // DATE FIX
            $eventDate = Carbon::createFromFormat('d-m-Y', $ed->event_date)->format('Y-m-d');
            $eventEndDate = Carbon::createFromFormat('d-m-Y', $ed->eventenddate)->format('Y-m-d');

            // TIME FIX
            $startTime = Carbon::createFromFormat('h:i a', strtolower($ed->event_starttime))->format('H:i:s');
            $endTime   = Carbon::createFromFormat('h:i a', strtolower($ed->event_endtime))->format('H:i:s');

            // COVER IMAGE (same filename)
            $coverImage = null;
            if (!empty($ed->cover_image)) {
                $coverImage = 'event_image/' . basename(parse_url($ed->cover_image, PHP_URL_PATH));
            }

            // ✅ INSERT EVENT (NEW ID)
            $newEventId = DB::table('events')->insertGetId([
                'title'             => $ed->title,
                'neighborhood_id'   => $ed->neighbrhood,
                'event_date'        => $eventDate,
                'event_end_date'    => $eventEndDate,
                'event_start_time'  => $startTime,
                'event_end_time'    => $endTime,
                'cover_image'       => $coverImage,
                'event_detail'      => $ed->event_detail,
                'address_line_one'  => $ed->addlineone,
                'address_line_two'  => $ed->addlinetwo,
                'status'            => $status,
                'user_id'           => $ed->created_by,
                'created_at'        => Carbon::parse($ed->created_date),
                'updated_at'        => Carbon::parse($ed->created_date),
            ]);

            // ============================
            // 📸 EVENT IMAGES (JSON ARRAY)
            // ============================
            $imageRows = DB::table('tbl_event_images')
                ->where('e_id', $ed->e_id)
                ->get();

            foreach ($imageRows as $imgRow) {

                if (!DB::table('users')->where('id', $imgRow->userid)->exists()) {
                    continue;
                }

                $images = json_decode($imgRow->image, true);
                if (!is_array($images)) continue;

                foreach ($images as $img) {

                    if (empty($img['img'])) continue;

                    $fileName = basename(parse_url($img['img'], PHP_URL_PATH));

                    DB::table('event_images')->insert([
                        'event_id'   => $newEventId,
                        'user_id'    => $imgRow->userid,
                        'image_path' => 'event_image/' . $fileName,
                        'created_at' => Carbon::parse($imgRow->created_on),
                        'updated_at' => Carbon::parse($imgRow->created_on),
                    ]);
                }
            }

            // ============================
            // 🤝 EVENT JOINS + ATTENDANCE
            // ============================
            $joins = DB::table('tbl_eventjoins')
                ->where('eventid', $ed->e_id)
                ->get();

            foreach ($joins as $j) {

                if (!DB::table('users')->where('id', $j->userid)->exists()) {
                    continue;
                }

                $joinId = DB::table('event_joins')->insertGetId([
                    'event_id'   => $newEventId,
                    'user_id'    => $j->userid,
                    'created_at' => Carbon::parse($j->createon),
                    'updated_at' => Carbon::parse($j->createon),
                ]);

                // 👇 STATUS = 1 → ATTENDED
                if ($j->status == 1) {
                    DB::table('event_attendances')->insert([
                        'event_join_id' => $joinId,
                        'is_attended'   => 1,
                        'created_at'    => Carbon::parse($j->createon),
                        'updated_at'    => Carbon::parse($j->createon),
                    ]);
                }
            }

            // ============================
            // 💬 EVENT COMMENTS
            // ============================
            $comments = DB::table('tbl_eventcomments')
                ->where('event_id', $ed->e_id)
                ->get();

            foreach ($comments as $c) {

                if (!DB::table('users')->where('id', $c->userid)->exists()) {
                    continue;
                }

                DB::table('event_comments')->insert([
                    'event_id'   => $newEventId,          // ✅ NEW EVENT ID
                    'user_id'    => $c->userid,
                    'comment'    => $c->commenttext,      // ✅ correct column
                    'created_at' => Carbon::parse($c->createon),
                    'updated_at' => Carbon::parse($c->createon),
                ]);
            }


            // ============================
            // ❤️ EVENT LIKES
            // ============================
            $likes = DB::table('tbl_eventlikes')
                ->where('eventid', $ed->e_id)
                ->get();

            foreach ($likes as $l) {

                if (!DB::table('users')->where('id', $l->userid)->exists()) {
                    continue;
                }

                DB::table('event_likes')->insert([
                    'event_id'   => $newEventId,
                    'user_id'    => $l->userid,
                    'status'     => $l->status, // 1 = liked
                    'created_at' => Carbon::parse($l->createon),
                    'updated_at' => Carbon::parse($l->createon),
                ]);
            }



            $this->info("✔ Event Migrated: {$ed->title}");
        }

        $this->info("🎯 EVENT MODULE FULLY MIGRATED");
    }
}
