<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MigrateGroupToNew extends Command
{
	// Run: php artisan migrate:group-to-new --truncate --copy-files
    protected $signature = 'migrate:group-to-new {--truncate : Truncate existing data in new tables} {--copy-files : Copy image files from groupimage folder}';
    protected $description = 'Migrate data from group tables to new tables with transformations';
    
    // Track counters
    private $groupSuccess = 0;
    private $groupSkipped = 0;
    private $groupFailed = 0;
    private $groupSkippedNoUser = 0;
    
    private $userGroupSuccess = 0;
    private $userGroupSkipped = 0;
    private $userGroupFailed = 0;
    private $userGroupSkippedNoUser = 0;
    private $userGroupSkippedNoGroup = 0;
    
    private $chatSuccess = 0;
    private $chatSkipped = 0;
    private $chatFailed = 0;
    private $chatSkippedNoUser = 0;
    private $chatSkippedNoGroup = 0;
    
    // File copying statistics
    private $filesCopied = 0;
    private $filesFailed = 0;

    public function handle()
    {
        $this->info('Starting migration...');
        
        $copyFiles = $this->option('copy-files');
        if ($copyFiles) {
            $this->info('File copying mode: ON - Group images will be copied from groupimage folder');
        } else {
            $this->info('File copying mode: OFF - Only URL transformation will be done');
        }

        try {
            $this->info('Step 1: Migrating user groups...');
            $this->migrateUserGroups($copyFiles);
            
            $this->info('Step 2: Migrating user join groups...');
            $this->migrateUserJoinGroups();
            
            $this->info('Step 3: Migrating group chats...');
            $this->migrateGroupChats();
            
            $this->showMigrationSummary($copyFiles);
            
            $this->info('✓ Migration completed successfully!');
        } catch (\Exception $e) {
            $this->error('Migration failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
        }
    }

    /**
     * Show migration summary
     */
    private function showMigrationSummary($copyFiles = false)
    {
        $this->info("\n" . str_repeat('=', 60));
        $this->info('MIGRATION SUMMARY');
        $this->info(str_repeat('=', 60));
        
        $this->info("\n1. USER GROUPS:");
        $this->info("   ✓ Migrated:          {$this->groupSuccess}");
        $this->info("   ⏭️ Skipped (no user):  {$this->groupSkippedNoUser}");
        $this->info("   ⏭️ Skipped (exists):   {$this->groupSkipped}");
        $this->info("   ✗ Failed:            {$this->groupFailed}");
        
        $this->info("\n2. USER JOIN GROUPS:");
        $this->info("   ✓ Migrated:          {$this->userGroupSuccess}");
        $this->info("   ⏭️ Skipped (no user):  {$this->userGroupSkippedNoUser}");
        $this->info("   ⏭️ Skipped (no group): {$this->userGroupSkippedNoGroup}");
        $this->info("   ⏭️ Skipped (exists):   {$this->userGroupSkipped}");
        $this->info("   ✗ Failed:            {$this->userGroupFailed}");
        
        $this->info("\n3. GROUP CHATS:");
        $this->info("   ✓ Migrated:          {$this->chatSuccess}");
        $this->info("   ⏭️ Skipped (no user):  {$this->chatSkippedNoUser}");
        $this->info("   ⏭️ Skipped (no group): {$this->chatSkippedNoGroup}");
        $this->info("   ⏭️ Skipped (other):    {$this->chatSkipped}");
        $this->info("   ✗ Failed:            {$this->chatFailed}");
        
        if ($copyFiles) {
            $this->info("\n4. FILE COPYING:");
            $this->info("   📁 Images copied:  {$this->filesCopied}");
            $this->info("   ✗ Images failed:   {$this->filesFailed}");
            $this->info("   Source folder:     groupimage/");
            $this->info("   Target folder:     group_images/");
        }
        
        $totalMigrated = $this->groupSuccess + $this->userGroupSuccess + $this->chatSuccess;
        $totalSkipped = $this->groupSkipped + $this->userGroupSkipped + $this->chatSkipped;
        $totalFailed = $this->groupFailed + $this->userGroupFailed + $this->chatFailed;
        $totalSkippedNoUser = $this->groupSkippedNoUser + $this->userGroupSkippedNoUser + $this->chatSkippedNoUser;
        $totalSkippedNoGroup = $this->userGroupSkippedNoGroup + $this->chatSkippedNoGroup;
        
        $this->info("\n" . str_repeat('=', 60));
        $this->info("TOTALS:");
        $this->info("   ✓ Total Migrated:    {$totalMigrated}");
        $this->info("   ⏭️ Total Skipped:     {$totalSkipped}");
        $this->info("      - No User:        {$totalSkippedNoUser}");
        $this->info("      - No Group:       {$totalSkippedNoGroup}");
        $this->info("      - Other Reasons:  " . ($totalSkipped - $totalSkippedNoUser - $totalSkippedNoGroup));
        $this->info("   ✗ Total Failed:      {$totalFailed}");
        
        if ($copyFiles) {
            $this->info("\n📁 FILE OPERATIONS:");
            $this->info("   Source: groupimage/UP_xxx.png");
            $this->info("   Target: group_images/ZMDKkVEfFjp9iuES0oSYc7kmZ59JXswsJbYnQ8kU.jpg");
            $this->info("   Note: Random 40-character filenames are generated");
        }
        
        $this->info(str_repeat('=', 60));
    }

    /**
     * Migrate tbl_mobile_usergroups to groups table
     */
    private function migrateUserGroups($copyFiles = false)
    {
        $oldGroups = DB::connection('mysql')
            ->table('tbl_mobile_usergroups')
            ->get();

        $this->info("Found " . count($oldGroups) . " groups to migrate");

        foreach ($oldGroups as $oldGroup) {
            try {
                // Check if group already exists in new table
                $existingGroup = DB::table('groups')
                    ->where('id', $oldGroup->id)
                    ->first();
                    
                if ($existingGroup) {
                    $this->line("⏭️ Skipped group (already exists): " . $oldGroup->groupname);
                    $this->groupSkipped++;
                    continue;
                }

                // Check if user exists
                if (empty($oldGroup->createdby)) {
                    $this->warn("⚠️ Createdby is empty for group {$oldGroup->id}: {$oldGroup->groupname}");
                    $this->groupSkippedNoUser++;
                    continue;
                }
                
                $userExists = DB::table('users')
                    ->where('id', $oldGroup->createdby)
                    ->exists();
                    
                if (!$userExists) {
                    $this->warn("⚠️ User {$oldGroup->createdby} not found. Skipping group: {$oldGroup->groupname}");
                    $this->groupSkippedNoUser++;
                    continue;
                }

                // Transform image URL format and copy file if needed
                $imagePath = $this->transformImageUrl($oldGroup->image, $copyFiles);

                // Transform join_type: 1 = public, 0 = private
                $joinType = $oldGroup->join_type == 1 ? 'public' : 'private';

                // Insert into new table
                $result = DB::table('groups')->insert([
                    'id' => $oldGroup->id,
                    'name' => $oldGroup->groupname,
                    'image' => $imagePath,
                    'description' => $oldGroup->description,
                    'neighborhood_id' => $oldGroup->neighbrhood,
                    'join_type' => $joinType,
                    'status' => $oldGroup->status,
                    'user_id' => $oldGroup->createdby,
                    'remarks' => null,
                    'created_at' => $oldGroup->createdon,
                    'updated_at' => $oldGroup->updatedon,
                    'updated_by' => $oldGroup->updatedby,
                ]);

                if ($result) {
                    $this->line("✓ Migrated group: " . $oldGroup->groupname);
                    $this->groupSuccess++;
                    
                    // Also add the group creator as Admin in group_users table
                    $this->addGroupCreatorAsAdmin($oldGroup);
                } else {
                    $this->error("✗ Failed to insert group: " . $oldGroup->groupname);
                    $this->groupFailed++;
                }
            } catch (\Exception $e) {
                $this->error("✗ Failed to migrate group {$oldGroup->id}: " . $e->getMessage());
                $this->groupFailed++;
            }
        }
    }

    /**
     * Transform image URL format and copy file if needed
     * From: https://neighbrsnook.com/oldadmin/groupimage/UP_65c61dba27770.png
     * To: group_images/ZMDKkVEfFjp9iuES0oSYc7kmZ59JXswsJbYnQ8kU.jpg
     * 
     * @param string $oldImageUrl The old image URL
     * @param bool $copyFiles Whether to copy the physical file
     * @return string|null The new image path or null
     */
    private function transformImageUrl($oldImageUrl, $copyFiles = false)
    {
        if (empty($oldImageUrl)) {
            $this->line("⏭️ No image URL for group");
            return null;
        }

        // Generate new filename with random string and .jpg extension
        $newFilename = 'group_images/' . Str::random(40) . '.jpg';
        
        // If copy-files flag is set, copy the physical file
        if ($copyFiles) {
            $this->copyGroupImage($oldImageUrl, $newFilename);
        }
        
        return $newFilename;
    }

    /**
     * Copy group image from old location to new location
     * 
     * @param string $oldImageUrl The old image URL
     * @param string $newImagePath The new image path
     * @return bool Success status
     */
    private function copyGroupImage($oldImageUrl, $newImagePath)
    {
        try {
            // Extract filename from old URL
            $filename = basename(parse_url($oldImageUrl, PHP_URL_PATH));
            
            // Determine source path - could be from URL or local path
            $sourcePath = null;
            
            // Check if it's a URL or local path
            if (filter_var($oldImageUrl, FILTER_VALIDATE_URL)) {
                // It's a URL like https://neighbrsnook.com/oldadmin/groupimage/UP_xxx.png
                $sourcePath = $oldImageUrl;
            } else {
                // It might be a local path
                $sourcePath = $oldImageUrl;
            }
            
            // Try to get the filename from the source path
            if (!$filename) {
                // If we can't extract filename from URL, use the last part of the path
                $filename = basename($sourcePath);
            }
            
            // Construct local source path
            $localSourcePath = storage_path("app/public/groupimage/{$filename}");
            
            // Check if file exists locally first
            if (file_exists($localSourcePath)) {
                $sourceFile = $localSourcePath;
                $sourceType = 'local';
            } else {
                // Try alternative location
                $altSourcePath = public_path("groupimage/{$filename}");
                if (file_exists($altSourcePath)) {
                    $sourceFile = $altSourcePath;
                    $sourceType = 'public';
                } else if (filter_var($sourcePath, FILTER_VALIDATE_URL)) {
                    // If it's a URL and file doesn't exist locally, we'll try to download it
                    $sourceFile = $sourcePath;
                    $sourceType = 'remote';
                } else {
                    $this->warn("⚠️ Source file not found: groupimage/{$filename}");
                    $this->filesFailed++;
                    return false;
                }
            }
            
            // Construct target path
            $targetPath = storage_path("app/public/{$newImagePath}");
            
            // Ensure target directory exists
            $targetDir = dirname($targetPath);
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
                $this->info("✓ Created directory: group_images/");
            }
            
            // Copy the file based on source type
            if ($sourceType === 'remote') {
                // Download from URL
                $fileContent = @file_get_contents($sourceFile);
                if ($fileContent === false) {
                    $this->warn("⚠️ Failed to download from URL: {$sourceFile}");
                    $this->filesFailed++;
                    return false;
                }
                
                if (file_put_contents($targetPath, $fileContent)) {
                    $this->info("✓ Downloaded image: {$filename} → {$newImagePath}");
                    $this->filesCopied++;
                    return true;
                } else {
                    $this->warn("⚠️ Failed to save downloaded file: {$filename}");
                    $this->filesFailed++;
                    return false;
                }
            } else {
                // Copy from local file
                if (copy($sourceFile, $targetPath)) {
                    $this->info("✓ Copied image: groupimage/{$filename} → {$newImagePath}");
                    $this->filesCopied++;
                    return true;
                } else {
                    $this->warn("⚠️ Failed to copy file: groupimage/{$filename}");
                    $this->filesFailed++;
                    return false;
                }
            }
        } catch (\Exception $e) {
            $this->warn("⚠️ Error copying group image: " . $e->getMessage());
            $this->filesFailed++;
            return false;
        }
    }

    /**
     * Add group creator as Admin in group_users table
     */
    private function addGroupCreatorAsAdmin($oldGroup)
    {
        try {
            // Check if the user already exists in group_users for this group
            $existing = DB::table('group_users')
                ->where('group_id', $oldGroup->id)
                ->where('user_id', $oldGroup->createdby)
                ->first();
                
            if ($existing) {
                $this->line("⏭️ Group creator already in group_users: User {$oldGroup->createdby} in Group {$oldGroup->id}");
                return;
            }

            // Check if user exists (double-check)
            $userExists = DB::table('users')
                ->where('id', $oldGroup->createdby)
                ->exists();
                
            if (!$userExists) {
                $this->warn("⚠️ User {$oldGroup->createdby} not found when adding as Admin for group {$oldGroup->id}");
                return;
            }

            // Transform status for group creator
            $status = $this->getGroupUserStatus(1); // Group creator should always be 'approved'

            // Don't set ID for group creator record (let it auto-increment)
            DB::table('group_users')->insert([
                'group_id' => $oldGroup->id,
                'user_id' => $oldGroup->createdby,
                'role' => 'Admin',
                'status' => $status,
                'joined_at' => $oldGroup->createdon,
                'created_at' => $oldGroup->createdon,
                'updated_at' => $oldGroup->createdon,
            ]);

            $this->line("✓ Added group creator as Admin: User {$oldGroup->createdby} in Group {$oldGroup->id}");
        } catch (\Exception $e) {
            $this->warn("⚠️ Failed to add group creator as Admin for group {$oldGroup->id}: " . $e->getMessage());
        }
    }

    /**
     * Get status value for group_users table
     */
    private function getGroupUserStatus($oldStatus)
    {
        // For ENUM('pending','approved','rejected')
        // Old status: 1 = active/joined, 2 = inactive/left
        // Map to: 1 -> 'approved', 2 -> 'rejected'
        return $oldStatus == 1 ? 'approved' : 'rejected';
    }

    /**
     * Migrate tbl_userjoingroup to group_users table
     */
    private function migrateUserJoinGroups()
    {
        $oldUserGroups = DB::connection('mysql')
            ->table('tbl_userjoingroup')
            ->get();

        $this->info("Found " . count($oldUserGroups) . " user group records to migrate");

        foreach ($oldUserGroups as $oldUserGroup) {
            try {
                // Skip if this is the group creator (already added in migrateUserGroups)
                $group = DB::table('groups')
                    ->where('id', $oldUserGroup->groupid)
                    ->first();
                
                if ($group && $group->user_id == $oldUserGroup->userid) {
                    $this->line("⏭️ Skipped (group creator already added): User {$oldUserGroup->userid} in Group {$oldUserGroup->groupid}");
                    $this->userGroupSkipped++;
                    continue;
                }

                // Check if group exists
                $groupExists = DB::table('groups')
                    ->where('id', $oldUserGroup->groupid)
                    ->exists();
                    
                if (!$groupExists) {
                    $this->line("⏭️ Skipped (group not found): Group {$oldUserGroup->groupid}");
                    $this->userGroupSkippedNoGroup++;
                    continue;
                }

                // Check if user exists
                if (empty($oldUserGroup->userid)) {
                    $this->line("⏭️ Skipped (user ID empty): Group {$oldUserGroup->groupid}");
                    $this->userGroupSkippedNoUser++;
                    continue;
                }
                
                $userExists = DB::table('users')
                    ->where('id', $oldUserGroup->userid)
                    ->exists();
                    
                if (!$userExists) {
                    $this->line("⏭️ Skipped (user not found): User {$oldUserGroup->userid}");
                    $this->userGroupSkippedNoUser++;
                    continue;
                }

                // Check if record already exists (by composite key)
                $existingUserGroup = DB::table('group_users')
                    ->where('group_id', $oldUserGroup->groupid)
                    ->where('user_id', $oldUserGroup->userid)
                    ->exists();
                    
                if ($existingUserGroup) {
                    $this->line("⏭️ Skipped user group (already exists): User {$oldUserGroup->userid} in Group {$oldUserGroup->groupid}");
                    $this->userGroupSkipped++;
                    continue;
                }

                // Check if ID already exists (for duplicate primary key issue)
                $idExists = DB::table('group_users')
                    ->where('id', $oldUserGroup->id)
                    ->exists();
                    
                if ($idExists) {
                    // Don't use the old ID, let it auto-increment
                    $id = null;
                    $this->line("⚠️ ID {$oldUserGroup->id} already exists, using auto-increment");
                } else {
                    $id = $oldUserGroup->id;
                }

                // Determine role: Member (default)
                $role = 'Member';

                // Transform status
                $status = $this->getGroupUserStatus($oldUserGroup->status);

                // Prepare data for insertion
                $data = [
                    'group_id' => $oldUserGroup->groupid,
                    'user_id' => $oldUserGroup->userid,
                    'role' => $role,
                    'status' => $status,
                    'joined_at' => $oldUserGroup->createon,
                    'created_at' => $oldUserGroup->createon,
                    'updated_at' => $oldUserGroup->createon,
                ];

                // Add ID only if it doesn't conflict
                if ($id !== null) {
                    $data['id'] = $id;
                }

                // Insert into new table
                $result = DB::table('group_users')->insert($data);

                if ($result) {
                    $this->line("✓ Migrated user group: User {$oldUserGroup->userid} in Group {$oldUserGroup->groupid} as {$role}");
                    $this->userGroupSuccess++;
                } else {
                    $this->error("✗ Failed to insert user group: User {$oldUserGroup->userid} in Group {$oldUserGroup->groupid}");
                    $this->userGroupFailed++;
                }
            } catch (\Exception $e) {
                $this->error("✗ Failed to migrate user group {$oldUserGroup->id}: " . $e->getMessage());
                $this->userGroupFailed++;
            }
        }
    }

    /**
     * Migrate tbl_groupchat to group_chats table
     */
    private function migrateGroupChats()
    {
        $oldChats = DB::connection('mysql')
            ->table('tbl_groupchat')
            ->whereNotNull('chat')
            ->where('chat', '!=', '')
            ->get();

        $this->info("Found " . count($oldChats) . " chat records to migrate");
        $this->info("Note: Each chat record may contain multiple messages");

        foreach ($oldChats as $oldChat) {
            try {
                // Check if group exists
                $groupExists = DB::table('groups')
                    ->where('id', $oldChat->groupid)
                    ->exists();
                    
                if (!$groupExists) {
                    $this->line("⏭️ Skipped chat (group not found): Group {$oldChat->groupid}");
                    $this->chatSkippedNoGroup++;
                    continue;
                }

                // Parse the JSON chat data
                $chatData = json_decode($oldChat->chat, true);
                $messagesProcessed = 0;
                $messagesSkipped = 0;
                $messagesSkippedNoUser = 0;

                if (is_array($chatData) && !empty($chatData)) {
                    foreach ($chatData as $message) {
                        try {
                            // Extract user_id from the chat data
                            $userId = isset($message['id']) ? $message['id'] : null;
                            $messageText = isset($message['message']) ? $message['message'] : '';
                            $messageDate = isset($message['date']) ? $message['date'] : $oldChat->chatdate;

                            if ($userId && !empty($messageText)) {
                                // Check if user exists
                                if (empty($userId)) {
                                    $messagesSkippedNoUser++;
                                    $messagesSkipped++;
                                    continue;
                                }
                                
                                $userExists = DB::table('users')
                                    ->where('id', $userId)
                                    ->exists();
                                    
                                if (!$userExists) {
                                    $messagesSkippedNoUser++;
                                    $messagesSkipped++;
                                    continue;
                                }

                                // Check if this specific message already exists
                                $existingMessage = DB::table('group_chats')
                                    ->where('group_id', $oldChat->groupid)
                                    ->where('user_id', $userId)
                                    ->where('message', $messageText)
                                    ->whereDate('created_at', $messageDate)
                                    ->exists();
                                    
                                if ($existingMessage) {
                                    $messagesSkipped++;
                                    continue;
                                }

                                // Insert into new table
                                DB::table('group_chats')->insert([
                                    'group_id' => $oldChat->groupid,
                                    'user_id' => $userId,
                                    'message' => $messageText,
                                    'created_at' => $messageDate,
                                    'updated_at' => $messageDate,
                                ]);

                                $messagesProcessed++;
                            } else {
                                $messagesSkipped++;
                            }
                        } catch (\Exception $e) {
                            $messagesSkipped++;
                        }
                    }
                    
                    if ($messagesProcessed > 0) {
                        $this->line("✓ Migrated chat: Group {$oldChat->groupid} ({$messagesProcessed} messages)");
                        $this->chatSuccess++;
                        
                        // Update statistics
                        $this->chatSkippedNoUser += $messagesSkippedNoUser;
                    } else {
                        $this->line("⏭️ Skipped chat (no valid messages): Group {$oldChat->groupid}");
                        $this->chatSkipped++;
                        $this->chatSkippedNoUser += $messagesSkippedNoUser;
                    }
                } else {
                    $this->line("⏭️ Skipped chat (empty or invalid data): Group {$oldChat->groupid}");
                    $this->chatSkipped++;
                }
            } catch (\Exception $e) {
                $this->error("✗ Failed to process chat {$oldChat->id}: " . $e->getMessage());
                $this->chatFailed++;
            }
        }
    }
}