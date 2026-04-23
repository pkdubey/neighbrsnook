<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class DefaultNearbyNeighborhoodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
 
        $oldNeighborhoods = DB::table('tbl_neighborhoods')->get();
        
        foreach ($oldNeighborhoods as $oldNeighborhood) {
            // Decode the JSON stored in the grouplist column.
            $groups = json_decode($oldNeighborhood->grouplist, true);
        
            // Check if the JSON decoded properly and is an array.
            if (is_array($groups)) {
                foreach ($groups as $group) {
                    // Insert a new record into default_nearby_neighborhoods.
                    // We assume the 'nbd_id' is the primary neighborhood id (n),
                    // and each group 'id' corresponds to the default nearby neighborhood id.
                    DB::table('default_nearby_neighborhoods')->insert([
                        'neighborhood_id'              => $oldNeighborhood->nbd_id,
                        'default_nearby_neighborhood_id' => (int) $group['id'], // cast to int if necessary
                        'created_at'                   => now(),
                        'updated_at'                   => now(),
                    ]);
                }
            }
        }
        
    }
}
