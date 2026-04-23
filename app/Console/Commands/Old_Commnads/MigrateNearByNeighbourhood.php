<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateNearByNeighbourhood extends Command
{
    protected $signature = 'migrate:nearby-neighbour';
    protected $description = 'Migrate Nearby Neighborhood data from old table';

    public function handle()
    {
        $oldData = DB::table('tbl_nearneighbrhood')->get();

        foreach ($oldData as $row) {

            if (!$row->grouplist) {
                continue;
            }

            // Decode JSON
            $groups = json_decode($row->grouplist, true);

            if (!is_array($groups)) {
                $this->error("Invalid JSON for user: {$row->userid}");
                continue;
            }

            foreach ($groups as $g) {
                if (!isset($g['id'])) {
                    continue;
                }

                if (DB::table('nearby_neighborhoods')
                    ->where('user_id', $row->userid)
                    ->where('neighborhood_id', $g['id'])
                    ->exists()
                ) {
                    continue;
                }

                DB::table('nearby_neighborhoods')->insert([
                    'user_id'         => $row->userid,
                    'neighborhood_id' => $g['id'],
                    'status'          => 1,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        $this->info("✅ Nearby Neighborhood Migration Completed Successfully!");
    }
}
