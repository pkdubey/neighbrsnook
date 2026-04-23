<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class MigratePostsToNewTable extends Command
{
	// Run: php artisan migrate:posts-to-new --truncate --copy-files
    protected $signature = 'migrate:posts-to-new {--truncate : Truncate existing data in new tables} {--copy-files : Copy image/video files to new location}';

    protected $description = 'Migrate posts and related data from old tables to new tables';

    public function handle()
    {
        try {
            $this->info('Starting migration from old tables to new tables...');
            
            $copyFiles = $this->option('copy-files');
            if ($copyFiles) {
                $this->info('File copying mode: ON - Files will be copied to new location');
            } else {
                $this->info('File copying mode: OFF - Only URL transformation will be done');
            }

            if ($this->option('truncate')) {
                $this->info('Truncating existing data in new tables...');
                DB::table('post_images')->truncate();
                DB::table('post_videos')->truncate();
                DB::table('post_interactions')->truncate();
                DB::table('comment_likes')->truncate();
                DB::table('comments')->truncate();
                DB::table('post_favorites')->truncate();
                DB::table('posts')->truncate();
                $this->info('✓ Tables truncated');
            }

            // 1) POSTS + MEDIA
            $oldPosts = DB::table('tbl_posts')
                ->select(
                    'post_id',
                    'posttype',
                    'neighbrhood',
                    'postmsg',
                    'postimg',
                    'image_size',
                    'userid',
                    'createon',
                    'status',
                    'remarks',
                    'updateby',
                    'updateon'
                )
                ->get();

            $this->info("Found {$oldPosts->count()} posts to migrate.");

            $postIdMap   = []; // old post_id => new posts.id
            $postCount   = 0;
            $imageCount  = 0;
            $videoCount  = 0;
            $errors      = [];
            $postsSkippedNoUser = 0;
            $filesCopied = ['images' => 0, 'videos' => 0];
            $filesFailed = ['images' => 0, 'videos' => 0];

            foreach ($oldPosts as $oldPost) {
                try {
                    // Check if user exists in users table
                    $userExists = DB::table('users')->where('id', $oldPost->userid)->exists();
                    if (!$userExists) {
                        $postsSkippedNoUser++;
                        $this->warn("Skipped post ID {$oldPost->post_id} - user ID {$oldPost->userid} does not exist");
                        continue;
                    }

                    DB::beginTransaction();

                    $postData = [
                        'user_id'         => $oldPost->userid,
                        'post_type_id'    => $this->getPostTypeId($oldPost->posttype),
                        'neighborhood_id' => $oldPost->neighbrhood,
                        'message'         => $oldPost->postmsg,
                        'status'          => $this->mapStatus($oldPost->status),
                        'created_at'      => $this->parseDate($oldPost->createon),
                        'updated_at'      => empty($oldPost->updateon) 
                            ? $this->parseDate($oldPost->createon) 
                            : $this->parseDate($oldPost->updateon),
                        'updated_by'      => $oldPost->updateby,
                        'remarks'         => $oldPost->remarks,
                    ];

                    $newPostId = DB::table('posts')->insertGetId($postData);
                    $postIdMap[$oldPost->post_id] = $newPostId;
                    $postCount++;

                    // MEDIA: images/videos from postimg JSON
                    if (!empty($oldPost->postimg) && $newPostId) {
                        $mediaItems = $this->parseMediaJson($oldPost->postimg);

                        foreach ($mediaItems as $media) {
                            if (!is_array($media)) {
                                continue;
                            }

                            // Handle Image
                            if (!empty($media['img'])) {
                                // Transform URL (always do this)
                                $newImageUrl = $this->transformImageUrl($media['img'], $oldPost->userid);
                                
                                // Create image directory structure
                                $imageDir = storage_path("app/public/user_postdata/post_images/{$oldPost->userid}");
                                if (!is_dir($imageDir)) {
                                    @mkdir($imageDir, 0755, true);
                                    $this->info("✓ Created image folder: User ID {$oldPost->userid}");
                                }
                                
                                // If copy-files flag is set, copy the physical file
                                if ($copyFiles) {
                                    $copyResult = $this->copyImageFile($media['img'], $oldPost->userid);
                                    if ($copyResult['success']) {
                                        $filesCopied['images']++;
                                        $imageFileSize = $copyResult['file_size'];
                                    } else {
                                        $filesFailed['images']++;
                                        $imageFileSize = $this->getRemoteFileSize($media['img']);
                                    }
                                } else {
                                    // Use remote file size if not copying
                                    $imageFileSize = !empty($oldPost->image_size) 
                                        ? (int)$oldPost->image_size 
                                        : $this->getRemoteFileSize($media['img']);
                                }

                                DB::table('post_images')->updateOrInsert(
                                    [
                                        'post_id'   => $newPostId,
                                        'image_url' => $newImageUrl,
                                    ],
                                    [
                                        'image_size' => $imageFileSize,
                                        'created_at' => $this->parseDate($oldPost->createon),
                                        'updated_at' => empty($oldPost->updateon) 
                                            ? $this->parseDate($oldPost->createon) 
                                            : $this->parseDate($oldPost->updateon),
                                    ]
                                );

                                $imageCount++;
                            }

                            // Handle Video
                            if (!empty($media['video'])) {
                                // Transform URL (always do this)
                                $newVideoUrl = $this->transformVideoUrl($media['video'], $oldPost->userid);
                                
                                // Create video directory structure
                                $videoDir = storage_path("app/public/user_postdata/post_videos/{$oldPost->userid}");
                                if (!is_dir($videoDir)) {
                                    @mkdir($videoDir, 0755, true);
                                    $this->info("✓ Created video folder: User ID {$oldPost->userid}");
                                }
                                
                                // If copy-files flag is set, copy the physical file
                                if ($copyFiles) {
                                    $copyResult = $this->copyVideoFile($media['video'], $oldPost->userid);
                                    if ($copyResult['success']) {
                                        $filesCopied['videos']++;
                                        $videoFileSize = $copyResult['file_size'];
                                    } else {
                                        $filesFailed['videos']++;
                                        $videoFileSize = $this->getRemoteFileSize($media['video']);
                                    }
                                } else {
                                    // Use remote file size if not copying
                                    $videoFileSize = !empty($oldPost->image_size) 
                                        ? (int)$oldPost->image_size 
                                        : $this->getRemoteFileSize($media['video']);
                                }

                                DB::table('post_videos')->updateOrInsert(
                                    [
                                        'post_id'   => $newPostId,
                                        'video_url' => $newVideoUrl,
                                    ],
                                    [
                                        'video_size' => $videoFileSize,
                                        'created_at' => $this->parseDate($oldPost->createon),
                                        'updated_at' => empty($oldPost->updateon) 
                                            ? $this->parseDate($oldPost->createon) 
                                            : $this->parseDate($oldPost->updateon),
                                    ]
                                );

                                $videoCount++;
                            }
                        }
                    }

                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    $errors[] = "Error migrating post ID {$oldPost->post_id}: " . $e->getMessage();
                    $this->error("✗ Error (post {$oldPost->post_id}): " . $e->getMessage());
                }
            }

            // 2) POST LIKES -> post_interactions
            $this->info('Migrating likes to post_interactions...');
            $oldLikes = DB::table('tbl_postlikes')
                ->select('id', 'userid', 'postid', 'likestatus', 'emojiunicode', 'createon')
                ->get();

            $interactionCount    = 0;
            $likesSkippedNoPost  = 0;
            $likesSkippedNoUser  = 0;

            foreach ($oldLikes as $like) {
                try {
                    // Check if user exists
                    $userExists = DB::table('users')->where('id', $like->userid)->exists();
                    if (!$userExists) {
                        $likesSkippedNoUser++;
                        $this->warn("Skipped like ID {$like->id} - user ID {$like->userid} does not exist");
                        continue;
                    }

                    $newPostId = $postIdMap[$like->postid] ?? null;
                    if (!$newPostId) {
                        $likesSkippedNoPost++;
                        $this->warn("Skipped like ID {$like->id} - postid {$like->postid} not migrated");
                        continue;
                    }

                    DB::table('post_interactions')->insert([
                        'user_id'       => $like->userid,
                        'post_id'       => $newPostId,
                        'like_status'   => (int)($like->likestatus ?? 0),
                        'emoji_unicode' => $like->emojiunicode ?? '',
                        'created_at'    => $this->parseDate($like->createon),
                        'updated_at'    => $this->parseDate($like->createon),
                    ]);

                    $interactionCount++;
                } catch (\Exception $e) {
                    $errors[] = "Error migrating like ID {$like->id}: " . $e->getMessage();
                    $this->warn("✗ Like ID {$like->id} error: " . $e->getMessage());
                }
            }

            // 3) COMMENTS -> comments
            $this->info('Migrating comments...');
            $oldComments = DB::table('tbl_postcomment')
                ->select(
                    'pc_id',
                    'postid',
                    'userid',
                    'commenttext',
                    'parent_id',
                    'createon'
                )
                ->get();

            $commentIdMap      = []; // old pc_id => new comments.id
            $commentCount      = 0;
            $commentsSkippedNoPost = 0;
            $commentsSkippedNoUser = 0;

            foreach ($oldComments as $cmt) {
                try {
                    // Check if user exists
                    $userExists = DB::table('users')->where('id', $cmt->userid)->exists();
                    if (!$userExists) {
                        $commentsSkippedNoUser++;
                        $this->warn("Skipped comment ID {$cmt->pc_id} - user ID {$cmt->userid} does not exist");
                        continue;
                    }

                    $newPostId = $postIdMap[$cmt->postid] ?? null;
                    if (!$newPostId) {
                        $commentsSkippedNoPost++;
                        $this->warn("Skipped comment ID {$cmt->pc_id} - postid {$cmt->postid} not migrated");
                        continue;
                    }

                    $data = [
                        'post_id'    => $newPostId,
                        'user_id'    => $cmt->userid,
                        'parent_id'  => null, // Will be updated in second pass if needed
                        'message'    => $cmt->commenttext,
                        'created_at' => $this->parseDate($cmt->createon),
                        'updated_at' => $this->parseDate($cmt->createon),
                    ];

                    $newCommentId = DB::table('comments')->insertGetId($data);
                    $commentIdMap[$cmt->pc_id] = $newCommentId;
                    $commentCount++;
                } catch (\Exception $e) {
                    $errors[] = "Error migrating comment ID {$cmt->pc_id}: " . $e->getMessage();
                    $this->warn("✗ Comment ID {$cmt->pc_id} error: " . $e->getMessage());
                }
            }

            // Second pass to update parent_id based on map
            $parentUpdated = 0;
            $parentSkippedNoUser = 0;
            foreach ($oldComments as $cmt) {
                if (!empty($cmt->parent_id)) {
                    try {
                        $childNewId  = $commentIdMap[$cmt->pc_id] ?? null;
                        $parentNewId = $commentIdMap[$cmt->parent_id] ?? null;

                        if ($childNewId && $parentNewId) {
                            // Check if both users exist for parent-child relationship
                            $childComment = DB::table('comments')->where('id', $childNewId)->first();
                            $parentComment = DB::table('comments')->where('id', $parentNewId)->first();
                            
                            if ($childComment && $parentComment) {
                                $childUserExists = DB::table('users')->where('id', $childComment->user_id)->exists();
                                $parentUserExists = DB::table('users')->where('id', $parentComment->user_id)->exists();
                                
                                if ($childUserExists && $parentUserExists) {
                                    DB::table('comments')
                                        ->where('id', $childNewId)
                                        ->update(['parent_id' => $parentNewId]);
                                    $parentUpdated++;
                                } else {
                                    $parentSkippedNoUser++;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        $this->warn("✗ Parent ID update error for comment {$cmt->pc_id}: " . $e->getMessage());
                    }
                }
            }

            // 4) COMMENT LIKES -> comment_likes
            $this->info('Migrating comment likes...');
            $oldCommentLikes = DB::table('tbl_post_comment_likes')
                ->select('id', 'userid', 'commentid', 'like_status', 'created_at')
                ->get();

            $commentLikesCount      = 0;
            $commentLikesSkippedNoComment = 0;
            $commentLikesSkippedNoUser = 0;

            foreach ($oldCommentLikes as $cl) {
                try {
                    // Check if user exists
                    $userExists = DB::table('users')->where('id', $cl->userid)->exists();
                    if (!$userExists) {
                        $commentLikesSkippedNoUser++;
                        $this->warn("Skipped comment like ID {$cl->id} - user ID {$cl->userid} does not exist");
                        continue;
                    }

                    $newCommentId = $commentIdMap[$cl->commentid] ?? null;
                    if (!$newCommentId) {
                        $commentLikesSkippedNoComment++;
                        $this->warn("Skipped comment like ID {$cl->id} - commentid {$cl->commentid} not migrated");
                        continue;
                    }

                    DB::table('comment_likes')->insert([
                        'user_id'    => $cl->userid,
                        'comment_id' => $newCommentId,
                        'created_at' => $this->parseDate($cl->created_at),
                        'updated_at' => $this->parseDate($cl->created_at),
                    ]);

                    $commentLikesCount++;
                } catch (\Exception $e) {
                    $errors[] = "Error migrating comment like ID {$cl->id}: " . $e->getMessage();
                    $this->warn("✗ Comment like ID {$cl->id} error: " . $e->getMessage());
                }
            }

            // 5) FAVORITES -> post_favorites
            $this->info('Migrating favorites...');
            $oldFavs = DB::table('tbl_postfavour')
                ->select('id', 'userid', 'postid', 'createon')
                ->get();

            $favoritesCount       = 0;
            $favoritesSkippedNoPost = 0;
            $favoritesSkippedNoUser = 0;

            foreach ($oldFavs as $fav) {
                try {
                    // Check if user exists
                    $userExists = DB::table('users')->where('id', $fav->userid)->exists();
                    if (!$userExists) {
                        $favoritesSkippedNoUser++;
                        $this->warn("Skipped favorite ID {$fav->id} - user ID {$fav->userid} does not exist");
                        continue;
                    }

                    $newPostId = $postIdMap[$fav->postid] ?? null;
                    if (!$newPostId) {
                        $favoritesSkippedNoPost++;
                        $this->warn("Skipped favorite ID {$fav->id} - postid {$fav->postid} not migrated");
                        continue;
                    }

                    DB::table('post_favorites')->insert([
                        'post_id'    => $newPostId,
                        'user_id'    => $fav->userid,
                        'created_at' => $this->parseDate($fav->createon),
                        'updated_at' => $this->parseDate($fav->createon),
                    ]);

                    $favoritesCount++;
                } catch (\Exception $e) {
                    $errors[] = "Error migrating favorite ID {$fav->id}: " . $e->getMessage();
                    $this->warn("✗ Favorite ID {$fav->id} error: " . $e->getMessage());
                }
            }

            // Summary
            $this->info("\n" . str_repeat('=', 60));
            $this->info("POSTS MIGRATION:");
            $this->info("Posts migrated:               {$postCount}");
            $this->info("  - Posts skipped (no user):  {$postsSkippedNoUser}");
            $this->info("Images migrated:              {$imageCount}");
            $this->info("Videos migrated:              {$videoCount}");
            
            if ($copyFiles) {
                $this->info("\nFILE COPY OPERATIONS:");
                $this->info("Images copied successfully:   {$filesCopied['images']}");
                $this->info("Videos copied successfully:   {$filesCopied['videos']}");
                $this->info("Images copy failed:           {$filesFailed['images']}");
                $this->info("Videos copy failed:           {$filesFailed['videos']}");
            } else {
                $this->info("\nFILE OPERATIONS:");
                $this->info("Mode: URL transformation only (no file copying)");
                $this->info("To copy files, run with: --copy-files flag");
            }
            
            $this->info("\nPOST INTERACTIONS:");
            $this->info("Post interactions:            {$interactionCount}");
            $this->info("  - Likes skipped (no user):  {$likesSkippedNoUser}");
            $this->info("  - Likes skipped (no post):  {$likesSkippedNoPost}");
            
            $this->info("\nCOMMENTS:");
            $this->info("Comments migrated:            {$commentCount}");
            $this->info("  - Comments skipped (no user): {$commentsSkippedNoUser}");
            $this->info("  - Comments skipped (no post): {$commentsSkippedNoPost}");
            $this->info("  - Parent IDs updated:       {$parentUpdated}");
            $this->info("  - Parent IDs skipped (no user): {$parentSkippedNoUser}");
            
            $this->info("\nCOMMENT LIKES:");
            $this->info("Comment likes migrated:       {$commentLikesCount}");
            $this->info("  - Comment likes skipped (no user): {$commentLikesSkippedNoUser}");
            $this->info("  - Comment likes skipped (no comment): {$commentLikesSkippedNoComment}");
            
            $this->info("\nFAVORITES:");
            $this->info("Favorites migrated:           {$favoritesCount}");
            $this->info("  - Favorites skipped (no user): {$favoritesSkippedNoUser}");
            $this->info("  - Favorites skipped (no post): {$favoritesSkippedNoPost}");

            if (!empty($errors)) {
                $this->error("\nErrors encountered:");
                foreach ($errors as $error) {
                    $this->error("  - {$error}");
                }
            }

            $this->info(str_repeat('=', 60));
            $this->info("✓ Migration completed successfully!");
            
            if ($copyFiles) {
                $this->info("📁 Source folders:");
                $this->info("  - user_postdata/userpostimage/ (or remote URLs)");
                $this->info("  - user_postdata/userpostvideo/ (or remote URLs)");
                $this->info("📁 Target folders created:");
                $this->info("  - user_postdata/post_images/{user_id}/");
                $this->info("  - user_postdata/post_videos/{user_id}/");
            } else {
                $this->info("📁 Folders created in: storage/app/public/user_postdata/");
            }
            
            $this->info("🌐 For web access, create symlink manually:");
            $this->info("   php artisan storage:link");
            $this->info("💡 Note: URL transformation is always done:");
            $this->info("   Old: https://corepanel.neighbrsnook.com/userpostimage/UP_xxx.jpg");
            $this->info("   New: user_postdata/post_images/{user_id}/UP_xxx.jpg");
            $this->info(str_repeat('=', 60) . "\n");

            return 0;

        } catch (\Exception $e) {
            $this->error('Migration failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Copy image file from old URL or local path to new location
     */
    private function copyImageFile($oldUrl, $userId)
    {
        $filename = basename($oldUrl);
        $newImagePath = "user_postdata/post_images/{$userId}/{$filename}";
        
        return $this->copyMediaFile($oldUrl, $newImagePath, 'image');
    }

    /**
     * Copy video file from old URL or local path to new location
     */
    private function copyVideoFile($oldUrl, $userId)
    {
        $filename = basename($oldUrl);
        $newVideoPath = "user_postdata/post_videos/{$userId}/{$filename}";
        
        return $this->copyMediaFile($oldUrl, $newVideoPath, 'video');
    }

    /**
     * Copy media file from source to destination
     * Supports both local files and remote URLs
     */
    private function copyMediaFile($source, $destination, $type = 'image')
    {
        try {
            $filename = basename($source);
            $targetPath = storage_path("app/public/{$destination}");
            
            // Ensure target directory exists
            $targetDir = dirname($targetPath);
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            
            // Check if source is a URL
            if (filter_var($source, FILTER_VALIDATE_URL)) {
                // Download from URL
                $fileContent = @file_get_contents($source);
                if ($fileContent === false) {
                    $this->warn("Failed to download from URL: {$source}");
                    return ['success' => false, 'file_size' => 0];
                }
                
                if (file_put_contents($targetPath, $fileContent)) {
                    $fileSize = filesize($targetPath);
                    $this->info("✓ Downloaded {$type} from URL: {$filename}");
                    return ['success' => true, 'file_size' => $fileSize];
                } else {
                    $this->warn("Failed to save downloaded file: {$filename}");
                    return ['success' => false, 'file_size' => 0];
                }
            } else {
                // Source is a local path
                $sourcePath = storage_path("app/public/{$source}");
                
                if (!file_exists($sourcePath)) {
                    // Check if source exists without storage path prefix
                    $altSourcePath = public_path($source);
                    if (file_exists($altSourcePath)) {
                        $sourcePath = $altSourcePath;
                    } else {
                        $this->warn("Source file not found: {$source}");
                        return ['success' => false, 'file_size' => 0];
                    }
                }
                
                // Copy the file
                if (copy($sourcePath, $targetPath)) {
                    $fileSize = filesize($targetPath);
                    $this->info("✓ Copied {$type}: {$filename}");
                    return ['success' => true, 'file_size' => $fileSize];
                } else {
                    $this->warn("Failed to copy file: {$filename}");
                    return ['success' => false, 'file_size' => 0];
                }
            }
        } catch (\Exception $e) {
            $this->warn("Error copying {$type} file: " . $e->getMessage());
            return ['success' => false, 'file_size' => 0];
        }
    }

    /**
     * Get file size from local file
     */
    private function getLocalFileSize($filePath)
    {
        try {
            $fullPath = storage_path("app/public/{$filePath}");
            if (file_exists($fullPath)) {
                return filesize($fullPath);
            }
        } catch (\Exception $e) {
            $this->warn("Could not get file size for: {$filePath}");
        }

        return 0;
    }

    /**
     * Get remote file size from URL
     */
    private function getRemoteFileSize($url)
    {
        try {
            $headers = @get_headers($url, 1);
            if ($headers && isset($headers['Content-Length'])) {
                return (int)$headers['Content-Length'];
            }
        } catch (\Exception $e) {
            $this->warn("Could not get file size for: {$url}");
        }

        return 0; // Return 0 if unable to fetch size
    }

    /**
     * Decode mixed media JSON (img/video entries).
     */
    private function parseMediaJson($json)
    {
        if (empty($json)) {
            return [];
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        return $decoded;
    }

    /**
     * Transform old image URL to new format:
     * Old:  https://corepanel.neighbrsnook.com/userpostimage/UP_xxx.jpg
     *       OR user_postdata/userpostimage/UP_xxx.jpg
     * New:  user_postdata/post_images/{user_id}/UP_xxx.jpg
     */
    private function transformImageUrl($oldUrl, $userId)
    {
        $filename = basename($oldUrl);
        return "user_postdata/post_images/{$userId}/{$filename}";
    }

    /**
     * Transform old video URL to new format:
     * Old:  https://corepanel.neighbrsnook.com/userpostvideo/UP_xxx.mp4
     *       OR user_postdata/userpostvideo/UP_xxx.mp4
     * New:  user_postdata/post_videos/{user_id}/UP_xxx.mp4
     */
    private function transformVideoUrl($oldUrl, $userId)
    {
        $filename = basename($oldUrl);
        return "user_postdata/post_videos/{$userId}/{$filename}";
    }

    private function getPostTypeId($oldPostType)
    {
        $postTypeMap = [
            'announcement'      => 1,
            'event'             => 2,
            'lost_and_found'    => 3,
            'community_message' => 4,
        ];

        return $postTypeMap[strtolower($oldPostType)] ?? 1;
    }

    private function mapStatus($oldStatus)
	{
		$statusMap = [
			'active'      => 1,
			'inactive'    => 0,
			'published'   => 1,
			'unpublished' => 0,
			'1'           => 1,
			'0'           => 0,
		];

		return (int)($statusMap[strtolower($oldStatus)] ?? 1);
	}

    private function parseDate($date)
    {
        if (empty($date)) {
            return Carbon::now();
        }

        try {
            return Carbon::parse($date);
        } catch (\Exception $e) {
            $this->warn("Could not parse date: {$date}");
            return Carbon::now();
        }
    }
}