<?php

namespace App\Console\Commands;

use App\Models\DefaultNearbyNeighborhood;
use App\Models\NearbyNeighborhood;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncBidirectionalNeighborhoods extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'neighborhoods:sync-bidirectional 
                            {--dry-run : Run the command without making actual changes}
                            {--neighborhood-id= : Process only specific neighborhood ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync bidirectional neighborhood relationships and update user assignments';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $specificNeighborhoodId = $this->option('neighborhood-id');

        if ($dryRun) {
            $this->warn('Running in DRY RUN mode - no changes will be made');
        }

        $this->info('Starting bidirectional neighborhood sync...');

        try {
            DB::beginTransaction();

            // Get all default nearby neighborhood relationships
            $defaultNearbyQuery = DefaultNearbyNeighborhood::query();
            
            if ($specificNeighborhoodId) {
                $defaultNearbyQuery->where('neighborhood_id', $specificNeighborhoodId)
                                  ->orWhere('default_nearby_neighborhood_id', $specificNeighborhoodId);
                $this->info("Processing only for neighborhood ID: {$specificNeighborhoodId}");
            }

            $defaultNearbyRelations = $defaultNearbyQuery->get();

            if ($defaultNearbyRelations->isEmpty()) {
                $this->warn('No default nearby neighborhood relationships found.');
                return 0;
            }

            $this->info("Found {$defaultNearbyRelations->count()} default nearby relationships to process");
            
            $stats = [
                'relationships_created' => 0,
                'relationships_updated' => 0,
                'users_updated' => 0,
                'errors' => 0
            ];

            // Process each default nearby relationship
            foreach ($defaultNearbyRelations as $relation) {
                $this->line("Processing relationship: Neighborhood {$relation->neighborhood_id} -> {$relation->default_nearby_neighborhood_id}");

                // Create/update bidirectional relationship
                $result = $this->syncBidirectionalRelationship(
                    $relation->neighborhood_id, 
                    $relation->default_nearby_neighborhood_id,
                    $dryRun
                );

                if ($result['created']) {
                    $stats['relationships_created']++;
                }
                if ($result['updated']) {
                    $stats['relationships_updated']++;
                }

                // Update users for both neighborhoods
                $neighborhoodsToProcess = [
                    $relation->neighborhood_id,
                    $relation->default_nearby_neighborhood_id
                ];

                foreach ($neighborhoodsToProcess as $neighborhoodId) {
                    $updated = $this->updateUsersForNeighborhood($neighborhoodId, $dryRun);
                    $stats['users_updated'] += $updated;
                }
            }

            if (!$dryRun) {
                DB::commit();
                $this->info('✅ Database changes committed successfully');
            } else {
                DB::rollBack();
                $this->info('📝 Dry run completed - no changes were made');
            }

            // Display statistics
            $this->displayStats($stats, $dryRun);

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('❌ Error: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return 1;
        }

        return 0;
    }

    /**
     * Sync bidirectional relationship between two neighborhoods
     */
    private function syncBidirectionalRelationship($neighborhoodId, $nearbyNeighborhoodId, $dryRun)
    {
        $result = ['created' => false, 'updated' => false];

        // Check if reverse relationship exists in default_nearby_neighborhoods
        $reverseExists = DefaultNearbyNeighborhood::where('neighborhood_id', $nearbyNeighborhoodId)
            ->where('default_nearby_neighborhood_id', $neighborhoodId)
            ->exists();

        if (!$reverseExists && !$dryRun) {
            // Create the reverse relationship
            DefaultNearbyNeighborhood::create([
                'neighborhood_id' => $nearbyNeighborhoodId,
                'default_nearby_neighborhood_id' => $neighborhoodId,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $result['created'] = true;
            $this->line("  ↳ Created reverse relationship: {$nearbyNeighborhoodId} -> {$neighborhoodId}");
        } elseif (!$reverseExists) {
            $this->line("  ↳ Would create reverse relationship: {$nearbyNeighborhoodId} -> {$neighborhoodId}");
            $result['created'] = true; // Count in dry run
        }

        // Update or create in nearby_neighborhoods table
        $this->syncNearbyNeighborhoodsTable($neighborhoodId, $nearbyNeighborhoodId, $dryRun, $result);

        return $result;
    }

    /**
     * Sync the nearby_neighborhoods table
     */
    private function syncNearbyNeighborhoodsTable($neighborhoodId, $nearbyNeighborhoodId, $dryRun, &$result)
    {
        // Get all users from the source neighborhood
        $users = User::where('neighborhood_id', $neighborhoodId)->get();

        foreach ($users as $user) {
            // Check if relationship already exists in nearby_neighborhoods
            $existingRelation = NearbyNeighborhood::where('user_id', $user->id)
                ->where('neighborhood_id', $nearbyNeighborhoodId)
                ->first();

            if (!$existingRelation && !$dryRun) {
                NearbyNeighborhood::create([
                    'user_id' => $user->id,
                    'neighborhood_id' => $nearbyNeighborhoodId,
                    'status' => 1, // Using 1 instead of 'active'
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                $result['updated'] = true;
                $this->line("    ↳ Added nearby neighborhood {$nearbyNeighborhoodId} for user {$user->id}");
            } elseif (!$existingRelation) {
                $result['updated'] = true; // Count in dry run
                $this->line("    ↳ Would add nearby neighborhood {$nearbyNeighborhoodId} for user {$user->id}");
            }
        }
    }

    /**
     * Update all users for a specific neighborhood
     */
    private function updateUsersForNeighborhood($neighborhoodId, $dryRun)
    {
        $updatedCount = 0;

        // Get all default nearby neighborhoods for this neighborhood
        $defaultNearby = DefaultNearbyNeighborhood::where('neighborhood_id', $neighborhoodId)
            ->pluck('default_nearby_neighborhood_id')
            ->toArray();

        // Get all users in this neighborhood
        $users = User::where('neighborhood_id', $neighborhoodId)->get();

        foreach ($users as $user) {
            foreach ($defaultNearby as $nearbyNeighborhoodId) {
                // Check if user already has this nearby neighborhood
                $exists = NearbyNeighborhood::where('user_id', $user->id)
                    ->where('neighborhood_id', $nearbyNeighborhoodId)
                    ->exists();

                if (!$exists && !$dryRun) {
                    NearbyNeighborhood::create([
                        'user_id' => $user->id,
                        'neighborhood_id' => $nearbyNeighborhoodId,
                        'status' => 1, // Using 1 instead of 'active'
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $updatedCount++;
                } elseif (!$exists) {
                    $updatedCount++;
                }
            }
        }

        if ($updatedCount > 0) {
            $this->line("  ↳ Would update {$updatedCount} user relationships for neighborhood {$neighborhoodId}");
        }

        return $updatedCount;
    }

    /**
     * Display statistics
     */
    private function displayStats($stats, $dryRun)
    {
        $this->newLine();
        $this->info('📊 Summary Statistics:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Default Nearby Relationships Created', $stats['relationships_created']],
                ['Nearby Neighborhoods Relationships Updated', $stats['relationships_updated']],
                ['User Nearby Associations Updated', $stats['users_updated']],
                ['Errors', $stats['errors']]
            ]
        );

        if ($dryRun) {
            $this->warn('Note: These are the changes that WOULD be made in actual run');
        }
    }
}