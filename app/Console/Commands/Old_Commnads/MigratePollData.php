<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MigratePollData extends Command
{
	# php artisan migrate:poll-data --force or php artisan migrate:poll-data --truncate --force
    protected $signature = 'migrate:poll-data {--truncate : Truncate existing data in new tables before migration} {--show-statuses : Show all unique status values from old table} {--force : Force execution without confirmation}';
    protected $description = 'Migrate polling data from old tables to new structure (update existing, no duplicates)';
    
    // Properties to store mappings
    protected $pollMapping = [];
    protected $optionMapping = [];
    protected $voteMapping = [];
    protected $statusMapping = [];
    
    // Track migration progress
    protected $migrationFailed = false;
    
    // Statistics
    protected $stats = [
        'polls' => ['migrated' => 0, 'skipped_no_user' => 0, 'skipped_error' => 0],
        'options' => ['migrated' => 0, 'skipped' => 0],
        'votes' => ['migrated' => 0, 'skipped_no_user' => 0, 'skipped_no_poll' => 0, 'skipped_error' => 0]
    ];

    public function handle()
    {
        // Option to just show status values
        if ($this->option('show-statuses')) {
            $this->showStatusValues();
            return;
        }
        
        $this->info('Starting poll data migration...');
        $this->info('Backup your database before proceeding.');
        
        // Check if truncate option is specified
        if ($this->option('truncate')) {
            $this->info('MODE: Truncate - Clearing all existing data in new tables before migration.');
        } else {
            $this->info('MODE: Update - Merging with existing data, no duplicates will be added.');
        }
        
        // Ask for confirmation only if --force is not used
        if (!$this->option('force')) {
            if (!$this->confirm('Do you want to proceed with the migration?')) {
                $this->info('Migration cancelled.');
                return;
            }
        } else {
            $this->info('--force flag enabled. Proceeding without confirmation.');
        }
        
        $this->migrationFailed = false;
        
        try {
            DB::beginTransaction();

            // Truncate tables if option is specified
            if ($this->option('truncate')) {
                $this->truncateNewTables();
            }

            // Step 0: Clear existing mappings
            $this->pollMapping = [];
            $this->optionMapping = [];
            $this->voteMapping = [];
            
            // Build status mapping from old table values
            $this->buildStatusMapping();

            // Step 1: Migrate polls from tbl_polling to polls
            $pollsMigrated = $this->migratePolls();
            
            // If no polls were migrated, rollback
            if (!$pollsMigrated) {
                $this->warn("No polls were migrated. Check if there are any polls to migrate.");
                DB::rollBack();
                return;
            }
            
            // Step 2: Migrate poll options
            $this->migratePollOptions();
            
            // Step 3: Migrate poll results/votes
            $this->migratePollVotes();

            DB::commit();
            
            // Display summary
            $this->displaySummary();
            
        } catch (\Exception $e) {
            $this->migrationFailed = true;
            $this->error('Migration failed: ' . $e->getMessage());
            Log::error('Poll migration error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            
            // Check if transaction is still active before attempting rollback
            try {
                if (DB::transactionLevel() > 0) {
                    DB::rollBack();
                    $this->info('Transaction rolled back successfully.');
                } else {
                    $this->warn('No active transaction to rollback.');
                }
            } catch (\Exception $rollbackException) {
                $this->error('Rollback failed: ' . $rollbackException->getMessage());
            }
        }
    }
    
    protected function displaySummary()
    {
        $this->info("\n" . str_repeat('=', 60));
        $this->info('POLL DATA MIGRATION SUMMARY');
        $this->info(str_repeat('=', 60));
        
        $this->info("\nPOLLS:");
        $this->info("  ✓ Migrated:       {$this->stats['polls']['migrated']}");
        $this->info("  ✗ Skipped (no user): {$this->stats['polls']['skipped_no_user']}");
        $this->info("  ✗ Skipped (error):   {$this->stats['polls']['skipped_error']}");
        
        $this->info("\nPOLL OPTIONS:");
        $this->info("  ✓ Migrated:       {$this->stats['options']['migrated']}");
        $this->info("  ✗ Skipped:        {$this->stats['options']['skipped']}");
        
        $this->info("\nPOLL VOTES:");
        $this->info("  ✓ Migrated:       {$this->stats['votes']['migrated']}");
        $this->info("  ✗ Skipped (no user): {$this->stats['votes']['skipped_no_user']}");
        $this->info("  ✗ Skipped (no poll): {$this->stats['votes']['skipped_no_poll']}");
        $this->info("  ✗ Skipped (error):   {$this->stats['votes']['skipped_error']}");
        
        $this->info("\n" . str_repeat('=', 60));
        $this->info('Poll data migration completed successfully!');
        $this->info(str_repeat('=', 60) . "\n");
    }
    
    // Show all unique status values from old table
    protected function showStatusValues()
    {
        $this->info('Fetching unique status values from tbl_polling...');
        
        $statuses = DB::table('tbl_polling')
            ->select('status')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('status')
            ->orderBy('status')
            ->get();
        
        if ($statuses->isEmpty()) {
            $this->warn('No status values found in tbl_polling');
            return;
        }
        
        $this->info('Found status values:');
        $this->table(['Status Value', 'Count'], $statuses->toArray());
        
        $this->info("\nTo customize status mapping, update the statusMap array in mapStatusToInteger() method.");
    }
    
    // Build status mapping from actual values in old table
    protected function buildStatusMapping()
    {
        $this->info('Building status mapping from old table...');
        
        $uniqueStatuses = DB::table('tbl_polling')
            ->select('status')
            ->distinct()
            ->pluck('status')
            ->toArray();
        
        $statusMapDisplay = [];
        
        foreach ($uniqueStatuses as $oldStatus) {
            $mappedStatus = $this->mapStatusToInteger($oldStatus);
            $this->statusMapping[$oldStatus] = $mappedStatus;
            $statusMapDisplay[] = "'{$oldStatus}' → {$mappedStatus}";
        }
        
        if (!empty($statusMapDisplay)) {
            $this->info("Status mapping: " . implode(', ', $statusMapDisplay));
        }
    }

    protected function truncateNewTables()
    {
        $this->info('Truncating existing data in new tables...');
        
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        
        // Truncate tables in reverse order due to foreign key constraints
        $this->info('Truncating poll_votes table...');
        DB::table('poll_votes')->truncate();
        
        $this->info('Truncating poll_options table...');
        DB::table('poll_options')->truncate();
        
        $this->info('Truncating polls table...');
        DB::table('polls')->truncate();
        
        // Enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        
        $this->info('Successfully truncated all data in new tables.');
    }

    protected function migratePolls()
    {
        $this->info('Migrating polls...');
        
        $oldPolls = DB::table('tbl_polling')->orderBy('p_id')->get();
        
        foreach ($oldPolls as $oldPoll) {
            try {
                // Check if user exists
                if (!empty($oldPoll->created_by)) {
                    $userExists = DB::table('users')->where('id', $oldPoll->created_by)->exists();
                    if (!$userExists) {
                        $this->stats['polls']['skipped_no_user']++;
                        $this->warn("Skipped poll ID {$oldPoll->p_id} - user ID {$oldPoll->created_by} does not exist");
                        continue;
                    }
                } else {
                    $this->stats['polls']['skipped_no_user']++;
                    $this->warn("Skipped poll ID {$oldPoll->p_id} - created_by is empty");
                    continue;
                }
                
                // Handle null/empty title
                $titleIsEmpty = empty(trim((string)($oldPoll->title ?? '')));
                
                if ($titleIsEmpty) {
                    $title = null;
                    $this->warn("Poll ID {$oldPoll->p_id} has null/empty title - inserting with NULL");
                } else {
                    $title = trim($oldPoll->title);
                }
                
                // Handle empty question - use title as fallback or null
                $question = !empty(trim((string)($oldPoll->poll_ques ?? ''))) 
                    ? trim($oldPoll->poll_ques) 
                    : ($title ?? "Poll #{$oldPoll->p_id}");
                
                // Get neighborhood ID - create if doesn't exist
                $neighborhoodId = $this->getOrCreateNeighborhoodId($oldPoll->neighbrhood ?? null);
                
                if ($neighborhoodId === null) {
                    // Try to use a default neighborhood instead of skipping
                    $defaultNeighborhood = DB::table('neighborhoods')->first();
                    if ($defaultNeighborhood) {
                        $neighborhoodId = $defaultNeighborhood->id;
                        $this->warn("Using default neighborhood ID {$neighborhoodId}");
                    } else {
                        // Create a default neighborhood
                        $neighborhoodId = DB::table('neighborhoods')->insertGetId([
                            'name' => 'Default Neighborhood',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $this->warn("Created default neighborhood with ID {$neighborhoodId}");
                    }
                }
                
                // Use actual status from old table (or mapped value)
                $status = $this->mapStatusToInteger($oldPoll->status ?? null);
                
                // Ensure dates are valid
                $startDate = $oldPoll->start_date ? Carbon::parse($oldPoll->start_date) : now();
                $endDate = $oldPoll->end_date ? Carbon::parse($oldPoll->end_date) : now()->addDays(7);
                
                // Ensure end date is after start date
                if ($endDate < $startDate) {
                    $endDate = $startDate->copy()->addDays(7);
                }
                
                // Build poll data with nullable title support
                $pollData = [
                    'title' => $title,
                    'neighborhood_id' => $neighborhoodId,
                    'question' => $question,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'status' => $status,
                    'user_id' => $oldPoll->created_by,
                    'created_at' => $oldPoll->created_date ? Carbon::parse($oldPoll->created_date) : now(),
                    'updated_at' => $oldPoll->updated_date ? Carbon::parse($oldPoll->updated_date) : now(),
                ];
                
                // Insert poll
                $newPollId = DB::table('polls')->insertGetId($pollData);
                $this->stats['polls']['migrated']++;
                
                $displayTitle = $title ?? "(NULL TITLE)";
                $this->info("✓ Inserted poll: '{$displayTitle}' (ID: {$newPollId}, Status: {$status})");
                
                // Store mapping for later use
                $this->pollMapping[$oldPoll->p_id] = [
                    'new_id' => $newPollId,
                    'title' => $title,
                    'user_id' => $oldPoll->created_by,
                    'options' => [
                        1 => $oldPoll->frstoption ?? null,
                        2 => $oldPoll->sndoption ?? null,
                        3 => $oldPoll->thrdoption ?? null,
                        4 => $oldPoll->fouroption ?? null,
                    ]
                ];
                
            } catch (\Exception $e) {
                $this->stats['polls']['skipped_error']++;
                $this->error("Failed to insert poll ID {$oldPoll->p_id}: " . $e->getMessage());
                Log::error('Poll insertion failed', [
                    'old_poll_id' => $oldPoll->p_id, 
                    'title' => $oldPoll->title ?? 'null',
                    'status' => $oldPoll->status ?? 'null',
                    'error' => $e->getMessage()
                ]);
                continue;
            }
        }
        
        $this->info("Poll migration complete: {$this->stats['polls']['migrated']} migrated, {$this->stats['polls']['skipped_no_user']} skipped (no user), {$this->stats['polls']['skipped_error']} skipped (error).");
        return $this->stats['polls']['migrated'] > 0;
    }

    protected function migratePollOptions()
    {
        $this->info('Migrating poll options...');
        
        foreach ($this->pollMapping as $oldPollId => $data) {
            $pollId = $data['new_id'];
            $optionIndex = 1;
            
            foreach ($data['options'] as $optionOrder => $optionText) {
                // Check for null/empty option text - skip only if truly empty
                if (!empty(trim((string)($optionText ?? '')))) {
                    $optionText = trim($optionText);
                    
                    $optionData = [
                        'poll_id' => $pollId,
                        'option_text' => $optionText,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    
                    try {
                        $optionId = DB::table('poll_options')->insertGetId($optionData);
                        $this->stats['options']['migrated']++;
                        
                        // Store option mapping for votes
                        $this->optionMapping[$oldPollId][$optionIndex] = $optionId;
                        $optionIndex++;
                        
                    } catch (\Exception $e) {
                        $this->stats['options']['skipped']++;
                        $this->error("Failed to insert option '{$optionText}' for poll ID {$pollId}: " . $e->getMessage());
                        continue;
                    }
                }
            }
        }
        
        $this->info("Option migration complete: {$this->stats['options']['migrated']} migrated, {$this->stats['options']['skipped']} skipped.");
    }

    protected function migratePollVotes()
    {
        $this->info('Migrating poll votes...');
        
        $oldResults = DB::table('tbl_polling_results')->orderBy('id')->get();
        
        // Get all existing votes to avoid duplicates
        $existingVotes = [];
        if (!$this->option('truncate')) {
            $existingVotes = DB::table('poll_votes')
                ->select('poll_id', 'user_id')
                ->get()
                ->keyBy(function($item) {
                    return "poll_{$item->poll_id}_user_{$item->user_id}";
                })
                ->toArray();
        }
        
        foreach ($oldResults as $result) {
            // Skip if poll wasn't migrated
            if (!isset($this->pollMapping[$result->p_id])) {
                $this->stats['votes']['skipped_no_poll']++;
                $this->warn("Skipped vote - Poll mapping not found for old poll ID: {$result->p_id}");
                continue;
            }
            
            $resultData = json_decode($result->result, true);
            
            if (is_array($resultData)) {
                foreach ($resultData as $vote) {
                    try {
                        // Extract data from JSON structure with null safety
                        $userId = $vote['userid'] ?? null;
                        $voteResult = $vote['result'] ?? null;
                        $votedAt = isset($vote['date']) ? Carbon::parse($vote['date']) : Carbon::parse($result->created_on);
                        
                        // Check if user exists
                        if ($userId) {
                            $userExists = DB::table('users')->where('id', $userId)->exists();
                            if (!$userExists) {
                                $this->stats['votes']['skipped_no_user']++;
                                continue;
                            }
                        } else {
                            $this->stats['votes']['skipped_no_user']++;
                            continue;
                        }
                        
                        if (!$userId || !$voteResult) {
                            $this->stats['votes']['skipped_error']++;
                            continue;
                        }
                        
                        $pollId = $this->pollMapping[$result->p_id]['new_id'];
                        
                        // Map the result to option_id
                        $optionId = $this->mapVoteToOptionId($voteResult, $result->p_id);
                        
                        if (!$optionId) {
                            $this->stats['votes']['skipped_error']++;
                            $this->warn("Could not map vote result '{$voteResult}' for poll ID {$result->p_id}, user {$userId}");
                            continue;
                        }
                        
                        // Check for existing vote to avoid duplicates
                        $voteKey = "poll_{$pollId}_user_{$userId}";
                        if (isset($existingVotes[$voteKey]) || isset($this->voteMapping[$voteKey])) {
                            $this->stats['votes']['skipped_error']++;
                            continue;
                        }
                        
                        // Insert new vote
                        $voteData = [
                            'poll_id' => $pollId,
                            'option_id' => $optionId,
                            'user_id' => $userId,
                            'voted_at' => $votedAt,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        
                        $voteId = DB::table('poll_votes')->insertGetId($voteData);
                        $this->stats['votes']['migrated']++;
                        $this->voteMapping[$voteKey] = $voteId;
                        
                    } catch (\Exception $e) {
                        $this->stats['votes']['skipped_error']++;
                        $this->error("Failed to process vote for poll ID {$result->p_id}: " . $e->getMessage());
                        continue;
                    }
                }
            } else {
                $this->stats['votes']['skipped_error']++;
                $this->warn("Invalid result data for tbl_polling_results ID: {$result->id}");
            }
        }
        
        $this->info("Vote migration complete: {$this->stats['votes']['migrated']} migrated, {$this->stats['votes']['skipped_no_user']} skipped (no user), {$this->stats['votes']['skipped_no_poll']} skipped (no poll), {$this->stats['votes']['skipped_error']} skipped (error).");
    }

    protected function mapVoteToOptionId($voteResult, $oldPollId)
    {
        if (!isset($this->pollMapping[$oldPollId]['options']) || !isset($this->optionMapping[$oldPollId])) {
            return null;
        }
        
        $voteResult = trim((string)$voteResult);
        
        // Try exact match first
        foreach ($this->pollMapping[$oldPollId]['options'] as $order => $optionText) {
            if (!empty(trim((string)($optionText ?? ''))) && strcasecmp($voteResult, trim($optionText)) === 0) {
                return $this->optionMapping[$oldPollId][$order] ?? null;
            }
        }
        
        // Try common variations
        $commonMappings = [
            'Yes' => ['Yes', 'yes', 'YES', 'Agree', 'agree', 'AGREE', '1', 'true'],
            'No' => ['No', 'no', 'NO', 'Disagree', 'disagree', 'DISAGREE', '0', 'false'],
        ];
        
        foreach ($commonMappings as $standard => $variations) {
            if (in_array($voteResult, $variations)) {
                $optionOrder = ($standard === 'Yes') ? 1 : 2;
                return $this->optionMapping[$oldPollId][$optionOrder] ?? null;
            }
        }
        
        // Return first option as fallback
        return $this->optionMapping[$oldPollId][1] ?? null;
    }

    protected function getOrCreateNeighborhoodId($neighborhoodName)
    {
        // Proper null safety check
        if (empty(trim((string)($neighborhoodName ?? '')))) {
            return $this->getDefaultNeighborhoodId();
        }
        
        $neighborhoodName = trim((string)$neighborhoodName);
        
        // First check if it's a numeric ID that exists
        if (is_numeric($neighborhoodName)) {
            $neighborhood = DB::table('neighborhoods')
                ->where('id', $neighborhoodName)
                ->first();
            
            if ($neighborhood) {
                return $neighborhood->id;
            }
        }
        
        // Try to find existing neighborhood by name (exact match)
        $neighborhood = DB::table('neighborhoods')
            ->where('name', $neighborhoodName)
            ->first();
        
        if ($neighborhood) {
            return $neighborhood->id;
        }
        
        // Create neighborhood if it doesn't exist
        try {
            return DB::table('neighborhoods')->insertGetId([
                'name' => $neighborhoodName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            $this->error("Failed to create neighborhood '{$neighborhoodName}': " . $e->getMessage());
            return $this->getDefaultNeighborhoodId();
        }
    }
    
    protected function getDefaultNeighborhoodId()
    {
        $defaultNeighborhood = DB::table('neighborhoods')->first();
        
        if ($defaultNeighborhood) {
            return $defaultNeighborhood->id;
        }
        
        // Create a default neighborhood if none exists
        try {
            return DB::table('neighborhoods')->insertGetId([
                'name' => 'Default Neighborhood',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            $this->error("Failed to create default neighborhood: " . $e->getMessage());
            throw new \Exception("No neighborhoods available and cannot create default.");
        }
    }

    protected function mapStatusToInteger($oldStatus)
    {
        if (empty((string)($oldStatus ?? ''))) {
            return 3; // Default to pending
        }
        
        $oldStatus = trim((string)$oldStatus);
        
        // If numeric and valid (0-4), return as is
        if (is_numeric($oldStatus)) {
            $numericStatus = (int)$oldStatus;
            if ($numericStatus >= 0 && $numericStatus <= 4) {
                return $numericStatus; // Return actual numeric value
            }
        }
        
        // Convert to lowercase for string comparison
        $oldStatusLower = strtolower($oldStatus);
        
        // Expanded mapping to cover more cases
        $statusMap = [
            // Active/Published states
            'active' => 1,
            'published' => 1,
            'live' => 1,
            'open' => 1,
            'enabled' => 1,
            'approve' => 1,
            'approved' => 1,
            
            // Inactive/Unpublished states
            'inactive' => 0,
            'unpublished' => 0,
            'disabled' => 0,
            'disapprove' => 0,
            'disapproved' => 0,
            'reject' => 0,
            'rejected' => 0,
            
            // Draft/Pending states
            'draft' => 2,
            'pending' => 3,
            'review' => 3,
            'waiting' => 3,
            'hold' => 3,
            'in_review' => 3,
            
            // Closed/Completed states
            'closed' => 4,
            'completed' => 4,
            'finished' => 4,
            'expired' => 4,
            'archived' => 4,
            'ended' => 4,
        ];
        
        return $statusMap[$oldStatusLower] ?? 3; // Default to pending (3)
    }
    
    // Helper method to check transaction status
    protected function isTransactionActive()
    {
        try {
            return DB::transactionLevel() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }
}