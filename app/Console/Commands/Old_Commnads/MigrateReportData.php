<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MigrateReportData extends Command
{
    /**
     * The name and signature of the console command.
     * php artisan migrate:report-data --truncate
     * @var string
     */
    protected $signature = 'migrate:report-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate data from tbl_report to post_reports table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting data migration from tbl_report to post_reports...');

        // Fetch all old report data
        $oldReports = DB::table('tbl_report')
            ->select([
                'id',
                'neighbrhood',
                'userid',
                'description',
                'report_id',
                'type',
                'tags',
                'report_time',
                'status',
                'process_remarks',
                'process_date',
                'reject_remarks',
                'reject_date',
                'process_by'
            ])
            ->get();

        $migratedCount = 0;
        $skippedCount = 0;

        foreach ($oldReports as $oldReport) {
            // Check if user exists
            $userExists = DB::table('users')->where('id', $oldReport->userid)->exists();
            
            if (!$userExists) {
                $skippedCount++;
                continue;
            }

            // Map type to corresponding column
            $typeMapping = [
                'Post' => 'post_id',
                'Business' => 'business_id',
                'Poll' => 'poll_id',
                'Event' => 'event_id',
                'Product' => 'product_id',
                'Group' => 'group_id',
            ];

            // Prepare the data for new table
            $newData = [
                'id' => $oldReport->id,
                'user_id' => $oldReport->userid,
                'message' => $oldReport->description ?: ($oldReport->neighbrhood ?: null),
                'report_cat_id' => 27,
                'created_at' => $oldReport->report_time,
                'updated_at' => $oldReport->report_time,
            ];

            // Map the type to appropriate column
            if (isset($typeMapping[$oldReport->type])) {
                $columnName = $typeMapping[$oldReport->type];
                $newData[$columnName] = $oldReport->report_id;
            }

            // Map status to admin_status and admin_reject_status
            $newData['admin_status'] = 0;
            $newData['admin_reject_status'] = 0;

            switch ($oldReport->status) {
                case 2: // Approved
                    $newData['admin_status'] = 1;
                    break;
                case 3: // Rejected
                    $newData['admin_reject_status'] = 1;
                    break;
                case 1: // Pending
                    $newData['admin_status'] = 0;
                    $newData['admin_reject_status'] = 0;
                    break;
                // Add more cases if needed for other status values
            }

            // Map dates and remarks
            if ($oldReport->process_date) {
                $newData['process_at'] = $oldReport->process_date;
            }

            if ($oldReport->reject_date) {
                $newData['reject_at'] = $oldReport->reject_date;
            }

            // Combine process_remarks and reject_remarks into admin_remarks
            $remarks = [];
            if ($oldReport->process_remarks) {
                $remarks[] = "Process Remarks: " . $oldReport->process_remarks;
            }
            if ($oldReport->reject_remarks) {
                $remarks[] = "Reject Remarks: " . $oldReport->reject_remarks;
            }
            if (!empty($remarks)) {
                $newData['admin_remarks'] = implode("\n", $remarks);
            }

            // Map process_by to approved_by
            if ($oldReport->process_by) {
                $newData['approved_by'] = $oldReport->process_by;
            }

            // Insert into new table
            try {
                DB::table('post_reports')->insert($newData);
                $migratedCount++;
            } catch (\Exception $e) {
                $this->error("Failed to migrate record ID {$oldReport->id}: " . $e->getMessage());
                $skippedCount++;
            }
        }

        $this->info("Migration completed!");
        $this->info("Migrated: {$migratedCount} records");
        $this->info("Skipped: {$skippedCount} records (users not found)");
        
        return Command::SUCCESS;
    }
}