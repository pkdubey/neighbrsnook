<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MigrateDeactivatedUsers extends Command
{
    protected $signature = 'migrate:deactivated-users {--force : Force update even if data exists}';
    protected $description = 'Migrate deactivated users data - update if exists, insert if not';

    public function handle()
    {
        $this->info('Starting migration of deactivated users...');
        
        // Get all existing user IDs for faster lookup
        $existingUsers = DB::table('users')->pluck('id')->toArray();
        $existingUserMap = array_flip($existingUsers);
        
        $migratedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;
        
        // Get all records from old table
        $oldRecords = DB::table('tbl_acc_deactivate')->get();
        
        $this->output->progressStart(count($oldRecords));
        
        foreach ($oldRecords as $record) {
            try {
                // Check if user exists
                if (!isset($existingUserMap[$record->userid])) {
                    $skippedCount++;
                    $this->output->progressAdvance();
                    continue;
                }
                
                // Calculate duration properly
                $durationDays = $this->calculateDurationProperly(
                    $record->from_date, 
                    $record->to_date,
                    $record->id
                );
                
                // Check if record already exists in new table
                $existingRecord = DB::table('deactivated_users')
                    ->where('id', $record->id)
                    ->first();
                
                // Prepare update data
                $updateData = [
                    'user_id' => $record->userid,
                    'duration_days' => $durationDays,
                    'deactivated_at' => $record->from_date,
                    'reactivated_at' => $record->to_date,
                    'updated_at' => $record->createon,
                ];
                
                if ($existingRecord) {
                    // Update existing record
                    DB::table('deactivated_users')
                        ->where('id', $record->id)
                        ->update($updateData);
                    $updatedCount++;
                    $this->info("✓ Updated record ID: {$record->id}");
                } else {
                    // Insert new record with created_at
                    DB::table('deactivated_users')->insert([
                        'id' => $record->id,
                        'user_id' => $record->userid,
                        'duration_days' => $durationDays,
                        'deactivated_at' => $record->from_date,
                        'reactivated_at' => $record->to_date,
                        'created_at' => $record->createon,
                        'updated_at' => $record->createon,
                    ]);
                    $migratedCount++;
                    $this->info("✓ Inserted record ID: {$record->id}");
                }
                
            } catch (\Exception $e) {
                $errorCount++;
                $this->error("✗ Error with record ID {$record->id}: " . $e->getMessage());
            }
            
            $this->output->progressAdvance();
        }
        
        $this->output->progressFinish();
        
        $this->info("\n" . str_repeat('=', 50));
        $this->info("MIGRATION SUMMARY");
        $this->info(str_repeat('=', 50));
        $this->table(
            ['Status', 'Count'],
            [
                ['New Records Inserted', $migratedCount],
                ['Existing Records Updated', $updatedCount],
                ['Skipped (User not found)', $skippedCount],
                ['Errors', $errorCount],
                ['Total Processed', count($oldRecords)]
            ]
        );
        
        return Command::SUCCESS;
    }
    
    private function calculateDurationProperly($fromDate, $toDate, $recordId = null)
    {
        // If either date is null, return null
        if (empty($fromDate) || empty($toDate)) {
            return null;
        }
        
        try {
            // Parse dates safely
            $from = Carbon::parse($fromDate);
            $to = Carbon::parse($toDate);
            
            // Calculate absolute difference in days (always positive)
            $duration = abs($to->diffInDays($from));
            
            // Return as integer
            return (int) $duration;
            
        } catch (\Exception $e) {
            if ($recordId) {
                $this->warn("Record {$recordId}: Error parsing dates '{$fromDate}' to '{$toDate}' - " . $e->getMessage());
            }
            return null;
        }
    }
}