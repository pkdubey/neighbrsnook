<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DirectoryNeighborhoodSeeder extends Seeder
{
    public function run(): void
    {
        $records = DB::table('mpk_public_dictory')->select('pd_Id', 'ndb_Id')->get();

        foreach ($records as $record) {
            $directoryId = $record->pd_Id;
            $neighborhoods = explode(',', $record->ndb_Id);

            foreach ($neighborhoods as $nid) {
                $nid = trim($nid);
                if (!empty($nid)) {
                    // Check if neighborhood exists
                    $exists = DB::table('neighborhoods')->where('id', $nid)->exists();
                    if ($exists) {
                        DB::table('directory_neighborhood')->insert([
                            'directory_id' => $directoryId,
                            'neighborhood_id' => (int) $nid,
                        ]);
                    } else {
                        echo "❌ Skipped: directory_id $directoryId with missing neighborhood_id $nid\n";
                    }
                }
            }
        }
    }
}
