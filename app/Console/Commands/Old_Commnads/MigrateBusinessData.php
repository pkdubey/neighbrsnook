<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MigrateBusinessData extends Command
{
	// run: php artisan migrate:business-data --truncate --copy-files
    protected $signature = 'migrate:business-data {--truncate : Truncate new tables before migration} {--copy-files : Copy image/video/document files to new location}';
    protected $description = 'Migrate business data from old tables to new tables (replace existing data)';

    // Track statistics
    private $stats = [
        'businesses' => [
            'migrated' => 0,
            'updated' => 0,
            'skipped_no_user' => 0,
            'skipped_error' => 0,
            'city_mapped' => 0,
            'weekly_formatted' => 0
        ],
        'weekly_offs' => [
            'processed' => 0,
            'days_mapped' => 0,
            'skipped' => 0
        ],
        'media' => [
            'processed' => 0,
            'media_mapped' => 0,
            'skipped_no_business' => 0,
            'skipped_error' => 0,
            'files_copied' => ['images' => 0, 'videos' => 0],
            'files_failed' => ['images' => 0, 'videos' => 0]
        ],
        'documents' => [
            'processed' => 0,
            'skipped_no_business' => 0,
            'skipped_error' => 0,
            'files_copied' => 0,
            'files_failed' => 0
        ],
        'ratings' => [
            'processed' => 0,
            'skipped_no_business' => 0,
            'skipped_no_user' => 0,
            'skipped_error' => 0
        ],
        'reviews' => [
            'processed' => 0,
            'skipped_no_business' => 0,
            'skipped_no_user' => 0,
            'skipped_error' => 0
        ]
    ];

    public function handle()
    {
        $this->info('Starting business data migration...');
        
        $copyFiles = $this->option('copy-files');
        if ($copyFiles) {
            $this->info('File copying mode: ON - Files will be copied to new location');
        } else {
            $this->info('File copying mode: OFF - Only URL transformation will be done');
        }

        if ($this->option('truncate')) {
            $this->truncateTables();
        }

        // Step 1: Migrate main business table
        $this->migrateBusinessTable();

        // Step 2: Migrate business weekly offs
        $this->migrateBusinessWeeklyOffs();

        // Step 3: Migrate business media (images/videos)
        $this->migrateBusinessMedia($copyFiles);

        // Step 4: Migrate business documents
        $this->migrateBusinessDocuments($copyFiles);

        // Step 5: Migrate business ratings
        $this->migrateBusinessRatings();

        // Step 6: Migrate business reviews
        $this->migrateBusinessReviews();

        // Show summary
        $this->displaySummary($copyFiles);
        
        $this->info('Business data migration completed successfully!');
    }

    private function displaySummary($copyFiles)
    {
        $this->info("\n" . str_repeat('=', 60));
        $this->info('BUSINESS DATA MIGRATION SUMMARY');
        $this->info(str_repeat('=', 60));
        
        $this->info("\n1. BUSINESSES:");
        $this->info("   ✓ Migrated:       {$this->stats['businesses']['migrated']}");
        $this->info("   ✓ Updated:        {$this->stats['businesses']['updated']}");
        $this->info("   ⏭️ Skipped (no user): {$this->stats['businesses']['skipped_no_user']}");
        $this->info("   ✗ Failed:         {$this->stats['businesses']['skipped_error']}");
        $this->info("   📍 Cities mapped:  {$this->stats['businesses']['city_mapped']}");
        $this->info("   📅 Weekly formatted: {$this->stats['businesses']['weekly_formatted']}");
        
        $this->info("\n2. WEEKLY OFFS:");
        $this->info("   ✓ Processed:      {$this->stats['weekly_offs']['processed']}");
        $this->info("   📅 Days mapped:    {$this->stats['weekly_offs']['days_mapped']}");
        
        $this->info("\n3. MEDIA:");
        $this->info("   ✓ Processed:      {$this->stats['media']['processed']}");
        $this->info("   ⏭️ Skipped (no business): {$this->stats['media']['skipped_no_business']}");
        $this->info("   📸 Media sizes:    {$this->stats['media']['media_mapped']}");
        if ($copyFiles) {
            $this->info("   📁 Images copied:  {$this->stats['media']['files_copied']['images']}");
            $this->info("   📁 Videos copied:  {$this->stats['media']['files_copied']['videos']}");
            $this->info("   ✗ Images failed:  {$this->stats['media']['files_failed']['images']}");
            $this->info("   ✗ Videos failed:  {$this->stats['media']['files_failed']['videos']}");
        }
        
        $this->info("\n4. DOCUMENTS:");
        $this->info("   ✓ Processed:      {$this->stats['documents']['processed']}");
        $this->info("   ⏭️ Skipped (no business): {$this->stats['documents']['skipped_no_business']}");
        if ($copyFiles) {
            $this->info("   📁 Documents copied: {$this->stats['documents']['files_copied']}");
            $this->info("   ✗ Documents failed:  {$this->stats['documents']['files_failed']}");
        }
        
        $this->info("\n5. RATINGS:");
        $this->info("   ✓ Processed:      {$this->stats['ratings']['processed']}");
        $this->info("   ⏭️ Skipped (no business): {$this->stats['ratings']['skipped_no_business']}");
        $this->info("   ⏭️ Skipped (no user):    {$this->stats['ratings']['skipped_no_user']}");
        
        $this->info("\n6. REVIEWS:");
        $this->info("   ✓ Processed:      {$this->stats['reviews']['processed']}");
        $this->info("   ⏭️ Skipped (no business): {$this->stats['reviews']['skipped_no_business']}");
        $this->info("   ⏭️ Skipped (no user):    {$this->stats['reviews']['skipped_no_user']}");
        
        if ($copyFiles) {
            $this->info("\n📁 FILE COPYING:");
            $this->info("   Source locations:");
            $this->info("     - businessimage/");
            $this->info("     - businessvideo/");
            $this->info("     - businessdocument/");
            $this->info("   Target locations:");
            $this->info("     - business/images/");
            $this->info("     - business/videos/");
            $this->info("     - business/documents/");
            $this->info("   ⚠️ Note: Original filenames are preserved");
        }
        
        $this->info(str_repeat('=', 60));
    }

    private function truncateTables()
    {
        $tables = ['businesses', 'business_weekly_offs', 'business_media', 'business_documents', 'business_ratings', 'business_reviews'];
        
        DB::statement("SET foreign_key_checks = 0;");
        foreach ($tables as $table) {
            DB::table($table)->truncate();
            $this->info("Truncated table: {$table}");
        }
        DB::statement("SET foreign_key_checks = 1;");
    }

    private function getCityId($cityName, $stateId)
    {
        if (empty($cityName)) return null;
        
        $cityId = DB::table('cities')
            ->where('name', 'LIKE', '%' . trim($cityName) . '%')
            ->where('state_id', $stateId)
            ->where('status', 1)
            ->value('id');
            
        return $cityId ? (int) $cityId : null;
    }

    private function getNextId($table)
    {
        return (int) DB::table($table)->max('id') + 1;
    }

    /** Convert weekly_off formats for businesses table */
    private function formatWeeklyOff($weeklyOffData)
    {
        if (empty($weeklyOffData) || !is_string($weeklyOffData)) {
            return null;
        }

        if ($weeklyOffData === '[Open All Days]' || $weeklyOffData === 'Open All Days') {
            return 'Open All Days';
        } elseif (str_starts_with($weeklyOffData, '[')) {
            // JSON array format: ["Monday", "Tuesday"]
            $daysArray = json_decode($weeklyOffData, true);
            if (is_array($daysArray) && !empty($daysArray)) {
                return implode(',', array_map('trim', $daysArray));
            }
        } else {
            // Single day: "Wednesday"
            return trim($weeklyOffData);
        }

        return null;
    }

    private function migrateBusinessTable()
    {
        $businesses = DB::table('tbl_business')->get();
        
        foreach ($businesses as $oldBusiness) {
            try {
                // Check if user exists
                if (empty($oldBusiness->created_by)) {
                    $this->warn("⚠️ Skipped business {$oldBusiness->b_id}: created_by is empty");
                    $this->stats['businesses']['skipped_no_user']++;
                    continue;
                }
                
                $userExists = DB::table('users')
                    ->where('id', $oldBusiness->created_by)
                    ->exists();
                    
                if (!$userExists) {
                    $this->warn("⚠️ Skipped business {$oldBusiness->b_id}: user ID {$oldBusiness->created_by} does not exist");
                    $this->stats['businesses']['skipped_no_user']++;
                    continue;
                }

                $statusMapping = [
                    0 => ['status' => 0, 'active_status' => 0, 'rejected' => 0],
                    1 => ['status' => 1, 'active_status' => 1, 'rejected' => 0],
                    2 => ['status' => 0, 'active_status' => 1, 'rejected' => 1],
                    3 => ['status' => 0, 'active_status' => 1, 'rejected' => 0],
                ];

                $statusData = $statusMapping[$oldBusiness->status] ?? ['status' => 0, 'active_status' => 0, 'rejected' => 0];
                $cityId = $this->getCityId($oldBusiness->city_id, $oldBusiness->state_id);
                
                // **FORMATTED weekly_off for businesses table**
                $formattedWeeklyOff = $this->formatWeeklyOff($oldBusiness->weekly_off);

                $businessData = [
                    'id' => (int) $oldBusiness->b_id,
                    'user_id' => (int) $oldBusiness->created_by,
                    'name' => $oldBusiness->business_name,
                    'neighborhood_id' => (int) $oldBusiness->neighbrhood,
                    'tag_line' => $oldBusiness->tag_line,
                    'category_id' => (int) $oldBusiness->category,
                    'description' => $oldBusiness->business_desc,
                    'from_time' => $oldBusiness->from_time,
                    'to_time' => $oldBusiness->to_time,
                    'weekly_off' => $formattedWeeklyOff, // ✅ FORMATTED: "Monday,Tuesday" or "Open All Days"
                    'doc_type' => $oldBusiness->doctype,
                    'address_line1' => $oldBusiness->address_line1,
                    'address_line2' => $oldBusiness->address_line2,
                    'country_id' => !empty($oldBusiness->country_id) ? (int) $oldBusiness->country_id : null,
                    'state_id' => !empty($oldBusiness->state_id) ? (int) $oldBusiness->state_id : null,
                    'city_id' => $cityId,
                    'pincode' => $oldBusiness->pincode,
                    'website' => $oldBusiness->web,
                    'email' => $oldBusiness->email,
                    'mobile' => $oldBusiness->mobile,
                    'telephone' => $oldBusiness->tel,
                    'status' => $statusData['status'],
                    'active_status' => $statusData['active_status'],
                    'rejected' => $statusData['rejected'],
                    'approved_on' => $oldBusiness->approved_on,
                    'remark' => $oldBusiness->remark,
                    'approved_by' => !empty($oldBusiness->created_by) ? (int) $oldBusiness->created_by : null,
                    'updated_status' => (int) $oldBusiness->status,
                    'created_at' => $oldBusiness->created_date,
                    'updated_at' => $oldBusiness->updated_date ?? now(),
                ];

                $existingBusiness = DB::table('businesses')->where('id', $oldBusiness->b_id)->first();

                if ($existingBusiness) {
                    DB::table('businesses')->where('id', $oldBusiness->b_id)->update($businessData);
                    $msg = "Updated business: {$oldBusiness->b_id}";
                    $msg .= $cityId ? " [City Mapped]" : "";
                    $msg .= $formattedWeeklyOff ? " [Weekly: {$formattedWeeklyOff}]" : "";
                    $this->line($msg);
                    $this->stats['businesses']['updated']++;
                    if ($cityId) $this->stats['businesses']['city_mapped']++;
                    if ($formattedWeeklyOff) $this->stats['businesses']['weekly_formatted']++;
                } else {
                    DB::table('businesses')->insert($businessData);
                    $msg = "Inserted business: {$oldBusiness->b_id}";
                    $msg .= $cityId ? " [City Mapped]" : "";
                    $msg .= $formattedWeeklyOff ? " [Weekly: {$formattedWeeklyOff}]" : "";
                    $this->line($msg);
                    $this->stats['businesses']['migrated']++;
                    if ($cityId) $this->stats['businesses']['city_mapped']++;
                    if ($formattedWeeklyOff) $this->stats['businesses']['weekly_formatted']++;
                }
                
            } catch (\Exception $e) {
                $this->error("✗ Failed to migrate business {$oldBusiness->b_id}: " . $e->getMessage());
                $this->stats['businesses']['skipped_error']++;
            }
        }

        $this->info("Business table: {$this->stats['businesses']['migrated']} migrated, {$this->stats['businesses']['updated']} updated");
    }

    private function migrateBusinessWeeklyOffs()
    {
        $businesses = DB::table('tbl_business')
            ->whereNotNull('weekly_off')
            ->where('weekly_off', '!=', '')
            ->get(['b_id', 'weekly_off']);

        $nextId = $this->getNextId('business_weekly_offs');

        foreach ($businesses as $oldBusiness) {
            try {
                // Check if business exists in new table
                $businessExists = DB::table('businesses')
                    ->where('id', $oldBusiness->b_id)
                    ->exists();
                    
                if (!$businessExists) {
                    $this->stats['weekly_offs']['skipped']++;
                    continue;
                }

                $newBizId = (int) $oldBusiness->b_id;
                
                DB::table('business_weekly_offs')->where('business_id', $newBizId)->delete();

                $weeklyOffData = $oldBusiness->weekly_off;
                $finalDayValue = '';

                if (is_string($weeklyOffData)) {
                    if ($weeklyOffData === '[Open All Days]' || $weeklyOffData === 'Open All Days') {
                        $finalDayValue = 'Open All Days';
                    } elseif (str_starts_with($weeklyOffData, '[')) {
                        $daysArray = json_decode($weeklyOffData, true);
                        if (is_array($daysArray) && !empty($daysArray)) {
                            $finalDayValue = implode(',', array_map('trim', $daysArray));
                        }
                    } else {
                        $finalDayValue = trim($weeklyOffData);
                    }
                }

                if (!empty($finalDayValue)) {
                    DB::table('business_weekly_offs')->insert([
                        'id' => $nextId++,
                        'business_id' => $newBizId,
                        'day_of_week' => $finalDayValue,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $this->stats['weekly_offs']['days_mapped']++;
                    $this->line("Weekly Offs table: {$newBizId} → {$finalDayValue}");
                }
                
                $this->stats['weekly_offs']['processed']++;
                
            } catch (\Exception $e) {
                $this->error("✗ Failed to migrate weekly offs for business {$oldBusiness->b_id}: " . $e->getMessage());
            }
        }

        $this->info("Weekly Offs table: {$this->stats['weekly_offs']['processed']} processed, {$this->stats['weekly_offs']['days_mapped']} days mapped");
    }

    /** UPDATED: Migrate business media with image_size → media_size and optional file copying */
    private function migrateBusinessMedia($copyFiles = false)
    {
        $oldMedias = DB::table('tbl_business')
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->get(['b_id', 'image', 'image_size']); // ✅ GET image_size

        $nextMediaId = $this->getNextId('business_media');
        
        foreach ($oldMedias as $oldBusiness) {
            try {
                // Check if business exists in new table
                $businessExists = DB::table('businesses')
                    ->where('id', $oldBusiness->b_id)
                    ->exists();
                    
                if (!$businessExists) {
                    $this->stats['media']['skipped_no_business']++;
                    continue;
                }

                $newBizId = (int) $oldBusiness->b_id;

                DB::table('business_media')->where('biz_id', $newBizId)->delete();

                $mediaItems = json_decode($oldBusiness->image, true) ?? [];
                $mediaSize = !empty($oldBusiness->image_size) ? (int) $oldBusiness->image_size : null; // ✅ CONVERT to int

                foreach ($mediaItems as $item) {
                    if (isset($item['img'])) {
                        // Generate new media path WITH ORIGINAL FILENAME
                        $newMediaUrl = $this->generateNewMediaPath($item['img'], 'image', true);
                        
                        // If copy-files flag is set, copy the image file WITH ORIGINAL FILENAME
                        if ($copyFiles) {
                            $copyResult = $this->copyBusinessFile($item['img'], 'image', true);
                            if ($copyResult['success']) {
                                $this->stats['media']['files_copied']['images']++;
                                $mediaSize = $copyResult['file_size'];
                            } else {
                                $this->stats['media']['files_failed']['images']++;
                            }
                        }
                        
                        DB::table('business_media')->insert([
                            'id' => $nextMediaId++,
                            'biz_id' => $newBizId,
                            'media_url' => $newMediaUrl,
                            'type' => 'image',
                            'media_size' => $mediaSize, // ✅ ADD media_size from image_size
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        if ($mediaSize) $this->stats['media']['media_mapped']++;
                    } elseif (isset($item['video'])) {
                        // Generate new media path WITH ORIGINAL FILENAME
                        $newMediaUrl = $this->generateNewMediaPath($item['video'], 'video', true);
                        
                        // If copy-files flag is set, copy the video file WITH ORIGINAL FILENAME
                        if ($copyFiles) {
                            $copyResult = $this->copyBusinessFile($item['video'], 'video', true);
                            if ($copyResult['success']) {
                                $this->stats['media']['files_copied']['videos']++;
                                $mediaSize = $copyResult['file_size'];
                            } else {
                                $this->stats['media']['files_failed']['videos']++;
                            }
                        }
                        
                        DB::table('business_media')->insert([
                            'id' => $nextMediaId++,
                            'biz_id' => $newBizId,
                            'media_url' => $newMediaUrl,
                            'type' => 'video',
                            'media_size' => $mediaSize, // ✅ ADD media_size from image_size
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        if ($mediaSize) $this->stats['media']['media_mapped']++;
                    }
                }
                $this->stats['media']['processed']++;
                
            } catch (\Exception $e) {
                $this->error("✗ Failed to migrate media for business {$oldBusiness->b_id}: " . $e->getMessage());
                $this->stats['media']['skipped_error']++;
            }
        }
        $this->info("Media: {$this->stats['media']['processed']} businesses processed, {$this->stats['media']['media_mapped']} media sizes mapped");
    }

    private function migrateBusinessDocuments($copyFiles = false)
    {
        $oldDocs = DB::table('tbl_business')
            ->whereNotNull('upload_document')
            ->where('upload_document', '!=', '')
            ->get(['b_id', 'upload_document']);

        $nextDocId = $this->getNextId('business_documents');
        
        foreach ($oldDocs as $oldBusiness) {
            try {
                // Check if business exists in new table
                $businessExists = DB::table('businesses')
                    ->where('id', $oldBusiness->b_id)
                    ->exists();
                    
                if (!$businessExists) {
                    $this->stats['documents']['skipped_no_business']++;
                    continue;
                }

                $newBizId = (int) $oldBusiness->b_id;

                DB::table('business_documents')->where('biz_id', $newBizId)->delete();

                $docItems = json_decode($oldBusiness->upload_document, true) ?? [];

                foreach ($docItems as $item) {
                    if (isset($item['doc'])) {
                        // Generate new document path WITH ORIGINAL FILENAME
                        $newDocUrl = $this->generateNewMediaPath($item['doc'], 'document', true);
                        
                        // If copy-files flag is set, copy the document file WITH ORIGINAL FILENAME
                        if ($copyFiles) {
                            $copyResult = $this->copyBusinessFile($item['doc'], 'document', true);
                            if ($copyResult['success']) {
                                $this->stats['documents']['files_copied']++;
                            } else {
                                $this->stats['documents']['files_failed']++;
                            }
                        }
                        
                        DB::table('business_documents')->insert([
                            'id' => $nextDocId++,
                            'biz_id' => $newBizId,
                            'doc' => $newDocUrl,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
                $this->stats['documents']['processed']++;
                
            } catch (\Exception $e) {
                $this->error("✗ Failed to migrate documents for business {$oldBusiness->b_id}: " . $e->getMessage());
                $this->stats['documents']['skipped_error']++;
            }
        }
        $this->info("Documents: {$this->stats['documents']['processed']} businesses processed");
    }

    private function migrateBusinessRatings()
    {
        $ratings = DB::table('tbl_businessrating')->get();
        $nextRatingId = $this->getNextId('business_ratings');
        
        foreach ($ratings as $rating) {
            try {
                // Check if business exists
                $oldBusiness = DB::table('tbl_business')->where('b_id', $rating->b_id)->first();
                
                if (!$oldBusiness) {
                    $this->warn("Skipped rating: b_id {$rating->b_id} (business not found)");
                    $this->stats['ratings']['skipped_no_business']++;
                    continue;
                }

                // Check if user exists
                if (empty($rating->userid)) {
                    $this->stats['ratings']['skipped_no_user']++;
                    continue;
                }
                
                $userExists = DB::table('users')
                    ->where('id', $rating->userid)
                    ->exists();
                    
                if (!$userExists) {
                    $this->warn("Skipped rating: user ID {$rating->userid} does not exist for business {$rating->b_id}");
                    $this->stats['ratings']['skipped_no_user']++;
                    continue;
                }

                $newBizId = (int) $rating->b_id;

                $ratingData = [
                    'id' => $nextRatingId++,
                    'business_id' => $newBizId,
                    'user_id' => (int) $rating->userid,
                    'neighborhood_id' => (int) $rating->neighbrhood,
                    'rating_value' => (float) $rating->rateno,
                    'created_at' => $rating->createon,
                    'updated_at' => now(),
                ];

                $existingRating = DB::table('business_ratings')
                    ->where('business_id', $newBizId)
                    ->where('user_id', $rating->userid)
                    ->first();

                if ($existingRating) {
                    DB::table('business_ratings')
                        ->where('id', $existingRating->id)
                        ->update($ratingData);
                    $this->line("Updated rating for business: {$newBizId}");
                } else {
                    DB::table('business_ratings')->insert($ratingData);
                    $this->line("Inserted rating for business: {$newBizId}");
                }
                
                $this->stats['ratings']['processed']++;
                
            } catch (\Exception $e) {
                $this->error("✗ Failed to migrate rating for business {$rating->b_id}: " . $e->getMessage());
                $this->stats['ratings']['skipped_error']++;
            }
        }

        $this->info("Ratings: {$this->stats['ratings']['processed']} processed, {$this->stats['ratings']['skipped_no_business']} skipped (no business), {$this->stats['ratings']['skipped_no_user']} skipped (no user)");
    }

    private function migrateBusinessReviews()
    {
        $reviews = DB::table('tbl_business_review')->get();
        $nextReviewId = $this->getNextId('business_reviews');
        
        foreach ($reviews as $review) {
            try {
                // Check if business exists
                $oldBusiness = DB::table('tbl_business')->where('b_id', $review->b_id)->first();
                
                if (!$oldBusiness) {
                    $this->warn("Skipped review: b_id {$review->b_id} (business not found)");
                    $this->stats['reviews']['skipped_no_business']++;
                    continue;
                }

                // Check if user exists
                if (empty($review->user_id)) {
                    $this->stats['reviews']['skipped_no_user']++;
                    continue;
                }
                
                $userExists = DB::table('users')
                    ->where('id', $review->user_id)
                    ->exists();
                    
                if (!$userExists) {
                    $this->warn("Skipped review: user ID {$review->user_id} does not exist for business {$review->b_id}");
                    $this->stats['reviews']['skipped_no_user']++;
                    continue;
                }

                $newBizId = (int) $review->b_id;

                $reviewData = [
                    'id' => $nextReviewId++,
                    'business_id' => $newBizId,
                    'user_id' => (int) $review->user_id,
                    'neighborhood_id' => (int) $oldBusiness->neighbrhood,
                    'review' => $review->review,
                    'review_date' => $review->review_date,
                    'status' => (int) $review->status,
                    'created_at' => $review->review_date,
                    'updated_at' => now(),
                ];

                $existingReview = DB::table('business_reviews')
                    ->where('business_id', $newBizId)
                    ->where('user_id', $review->user_id)
                    ->first();

                if ($existingReview) {
                    DB::table('business_reviews')
                        ->where('id', $existingReview->id)
                        ->update($reviewData);
                    $this->line("Updated review for business: {$newBizId}");
                } else {
                    DB::table('business_reviews')->insert($reviewData);
                    $this->line("Inserted review for business: {$newBizId}");
                }
                
                $this->stats['reviews']['processed']++;
                
            } catch (\Exception $e) {
                $this->error("✗ Failed to migrate review for business {$review->b_id}: " . $e->getMessage());
                $this->stats['reviews']['skipped_error']++;
            }
        }

        $this->info("Reviews: {$this->stats['reviews']['processed']} processed, {$this->stats['reviews']['skipped_no_business']} skipped (no business), {$this->stats['reviews']['skipped_no_user']} skipped (no user)");
    }

    /**
     * Copy business file from old location to new location
     * Supports: businessimage/, businessvideo/, businessdocument/
     * 
     * @param string $oldPath The old file path or URL
     * @param string $type Type of file: 'image', 'video', 'document'
     * @param bool $keepOriginalName Whether to keep the original filename
     * @return array Success status and file size
     */
    private function copyBusinessFile($oldPath, $type = 'image', $keepOriginalName = false)
    {
        try {
            $filename = basename($oldPath);
            
            // Determine source directory based on type
            $sourceDir = match($type) {
                'image' => 'business/businessimage',
                'video' => 'business/businessvideo',
                'document' => 'business/businessdocument',
                default => 'business'
            };
            
            // Determine target directory based on type
            $targetDir = match($type) {
                'image' => 'business/images',
                'video' => 'business/videos',
                'document' => 'business/documents',
                default => 'business'
            };
            
            // Use original filename if keepOriginalName is true
            if ($keepOriginalName) {
                $newFilename = $filename;
            } else {
                // Generate new filename with unique ID
                $extension = pathinfo($filename, PATHINFO_EXTENSION);
                $newFilename = uniqid() . '.' . $extension;
            }
            
            // Source and target paths
            $sourcePath = storage_path("app/public/{$sourceDir}/{$filename}");
            $targetPath = storage_path("app/public/{$targetDir}/{$newFilename}");
            
            // Check if source file exists
            if (!file_exists($sourcePath)) {
                // Try alternative locations
                $altSourcePath = public_path("{$sourceDir}/{$filename}");
                if (file_exists($altSourcePath)) {
                    $sourcePath = $altSourcePath;
                } else {
                    $this->warn("Source file not found: {$sourceDir}/{$filename}");
                    return ['success' => false, 'file_size' => 0];
                }
            }
            
            // Ensure target directory exists
            $targetDirPath = dirname($targetPath);
            if (!is_dir($targetDirPath)) {
                @mkdir($targetDirPath, 0755, true);
            }
            
            // Copy the file
            if (copy($sourcePath, $targetPath)) {
                $fileSize = filesize($targetPath);
                $this->info("✓ Copied {$type}: {$sourceDir}/{$filename} → {$targetDir}/{$newFilename}");
                return ['success' => true, 'file_size' => $fileSize];
            } else {
                $this->warn("Failed to copy file: {$sourceDir}/{$filename}");
                return ['success' => false, 'file_size' => 0];
            }
        } catch (\Exception $e) {
            $this->warn("Error copying {$type} file: " . $e->getMessage());
            return ['success' => false, 'file_size' => 0];
        }
    }

    /**
     * Generate new media path
     * 
     * @param string $oldUrl The old URL or path
     * @param string $type Type of file: 'image', 'video', 'document'
     * @param bool $keepOriginalName Whether to keep the original filename
     * @return string The new media path
     */
    private function generateNewMediaPath($oldUrl, $type, $keepOriginalName = false)
    {
        $filename = basename(parse_url($oldUrl, PHP_URL_PATH));
        
        // Use original filename if keepOriginalName is true
        if ($keepOriginalName) {
            $newFilename = $filename;
        } else {
            // Generate new filename with unique ID
            $extension = pathinfo($filename, PATHINFO_EXTENSION);
            $newFilename = uniqid() . '.' . $extension;
        }
        
        return match($type) {
            'image' => 'business/images/' . $newFilename,
            'video' => 'business/videos/' . $newFilename,
            'document' => 'business/documents/' . $newFilename,
            default => 'business/' . $newFilename
        };
    }
}