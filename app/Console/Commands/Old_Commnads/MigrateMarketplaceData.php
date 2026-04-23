<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateMarketplaceData extends Command
{
	// Run: php artisan migrate:marketplace-data --truncate --copy-files
    protected $signature = 'migrate:marketplace-data {--truncate : Truncate existing data in new tables} {--copy-files : Copy image/video files from old folders}';
    protected $description = 'Migrate data from old marketplace tables to new ones';

    // File copying statistics
    private $filesCopied = ['images' => 0, 'videos' => 0];
    private $filesFailed = ['images' => 0, 'videos' => 0];

    public function handle()
    {
        $this->info('Starting marketplace data migration...');
        
        $copyFiles = $this->option('copy-files');
        if ($copyFiles) {
            $this->info('File copying mode: ON - Files will be copied from old folders');
        } else {
            $this->info('File copying mode: OFF - Only URL transformation will be done');
        }

        // Check if users table exists
        if (!Schema::hasTable('users')) {
            $this->error('Users table does not exist! Migration cannot proceed.');
            return 1;
        }

        // Disable foreign key checks temporarily
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            // Truncate tables if option is set
            if ($this->option('truncate')) {
                $this->info('Truncating existing data in new tables...');
                
                $tablesToTruncate = [
                    'marketplace_products',
                    'marketplace_product_images',
                    'marketplace_product_chats',
                    'marketplace_wishlist'
                ];
                
                foreach ($tablesToTruncate as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->truncate();
                        $this->info("✓ Truncated {$table}");
                    }
                }
            }

            // Check if all target tables exist
            $requiredTables = [
                'marketplace_products',
                'marketplace_product_images',
                'marketplace_product_chats',
                'marketplace_wishlist'
            ];
            
            foreach ($requiredTables as $table) {
                if (!Schema::hasTable($table)) {
                    $this->error("Required table '{$table}' does not exist!");
                    return 1;
                }
            }

            // 1. Migrate products from mpk_products to marketplace_products
            $this->migrateProducts();

            // 2. Migrate product images (with optional file copying)
            $this->migrateProductImages($copyFiles);

            // 3. Migrate chat messages
            $this->migrateChatMessages();

            // 4. Migrate wishlists
            $this->migrateWishlists();

            // Show file copying summary if applicable
            if ($copyFiles) {
                $this->showFileCopyingSummary();
            }

            $this->info('Marketplace data migration completed successfully!');
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Error during migration: ' . $e->getMessage());
            return 1;
        } finally {
            // Re-enable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function showFileCopyingSummary()
    {
        $this->info("\n" . str_repeat('=', 60));
        $this->info('FILE COPYING SUMMARY');
        $this->info(str_repeat('=', 60));
        
        $this->info("\n📁 IMAGES:");
        $this->info("   ✓ Copied successfully: {$this->filesCopied['images']}");
        $this->info("   ✗ Failed to copy:      {$this->filesFailed['images']}");
        $this->info("   Source: marketplace/images/");
        $this->info("   Target: marketplace/product_images/{user_id}/");
        
        $this->info("\n📹 VIDEOS:");
        $this->info("   ✓ Copied successfully: {$this->filesCopied['videos']}");
        $this->info("   ✗ Failed to copy:      {$this->filesFailed['videos']}");
        $this->info("   Source: marketplace/videos/");
        $this->info("   Target: marketplace/product_files/{user_id}/");
        
        $this->info("\n📝 NOTES:");
        $this->info("   - Images: Original filenames preserved");
        $this->info("   - Videos: Original or generated filenames used");
        $this->info(str_repeat('=', 60));
    }

    private function migrateProducts()
    {
        $this->info('Migrating products...');

        $oldProducts = DB::table('mpk_products')->get();
        $migratedCount = 0;
        $skippedNoUserCount = 0;

        foreach ($oldProducts as $oldProduct) {
            // Check if user exists
            $userExists = DB::table('users')->where('id', $oldProduct->created_by)->exists();
            if (!$userExists) {
                $skippedNoUserCount++;
                $this->warn("Skipped product ID {$oldProduct->id} - user ID {$oldProduct->created_by} does not exist");
                continue;
            }

            $pStatus = $oldProduct->p_status;
            $saleStatus = 0;

            // Transform p_status
            if ($pStatus == 2) {
                $pStatus = 1;
                $saleStatus = 1; // Sold
            }

            // Map created_by to user_id
            $userId = $oldProduct->created_by;

            // Check if categories table exists
            $catId = $oldProduct->cat_id;
            if ($catId && Schema::hasTable('categories')) {
                $catExists = DB::table('categories')->where('id', $catId)->exists();
                if (!$catExists) {
                    $catId = null;
                    $this->warn("Category ID {$oldProduct->cat_id} does not exist. Setting to NULL for product ID: {$oldProduct->id}");
                }
            } elseif ($catId) {
                // Categories table doesn't exist
                $catId = null;
                $this->warn("Categories table does not exist. Setting cat_id to NULL for product ID: {$oldProduct->id}");
            }

            // Check if neighborhoods table exists
            $neighborhoodId = $oldProduct->neighborhood_id;
            if ($neighborhoodId && Schema::hasTable('neighborhoods')) {
                $neighborhoodExists = DB::table('neighborhoods')->where('id', $neighborhoodId)->exists();
                if (!$neighborhoodExists) {
                    $neighborhoodId = null;
                    $this->warn("Neighborhood ID {$oldProduct->neighborhood_id} does not exist. Setting to NULL for product ID: {$oldProduct->id}");
                }
            } elseif ($neighborhoodId) {
                // Neighborhoods table doesn't exist
                $neighborhoodId = null;
                $this->warn("Neighborhoods table does not exist. Setting neighborhood_id to NULL for product ID: {$oldProduct->id}");
            }

            // Insert into marketplace_products table
            DB::table('marketplace_products')->updateOrInsert(
                ['id' => $oldProduct->id],
                [
                    'user_id' => $userId,
                    'neighborhood_id' => $neighborhoodId,
                    'p_title' => $oldProduct->p_title,
                    'p_description' => $oldProduct->p_description,
                    'p_quantity' => $oldProduct->p_quantity,
                    'sale_type' => $oldProduct->sale_type,
                    'sale_price' => $oldProduct->sale_price,
                    'brand_name' => $oldProduct->brand_name,
                    'cat_id' => $catId,
                    'p_status' => $pStatus,
                    'sale_status' => $saleStatus,
                    'created_at' => $oldProduct->created_at,
                    'updated_at' => $oldProduct->updated_at,
                ]
            );

            $migratedCount++;
        }

        $this->info("Products migrated: {$migratedCount}, skipped (no user): {$skippedNoUserCount}");
    }

    private function migrateProductImages($copyFiles = false)
    {
        if ($copyFiles) {
            $this->info('Migrating product images with file copying...');
        } else {
            $this->info('Migrating product images (URLs only)...');
        }

        // Clear existing images for migrated products
        $migratedProductIds = DB::table('marketplace_products')->pluck('id')->toArray();
        
        if (!empty($migratedProductIds)) {
            DB::table('marketplace_product_images')
                ->whereIn('product_id', $migratedProductIds)
                ->delete();
        }

        $migratedProducts = DB::table('marketplace_products')
            ->join('mpk_products', 'marketplace_products.id', '=', 'mpk_products.id')
            ->select('marketplace_products.id as new_id', 'mpk_products.*')
            ->get();

        $imageCount = 0;
        $videoCount = 0;
        $skippedNoUserCount = 0;

        foreach ($migratedProducts as $product) {
            if ($product->p_images) {
                $images = json_decode($product->p_images, true);
                
                if (is_array($images) && !empty($images)) {
                    // Check if user exists
                    $userExists = DB::table('users')->where('id', $product->created_by)->exists();
                    if (!$userExists) {
                        $skippedNoUserCount++;
                        continue;
                    }

                    foreach ($images as $image) {
                        if (isset($image['img'])) {
                            $this->processMediaUrl($image['img'], $product->new_id, $product->created_by, 'image', $copyFiles);
                            $imageCount++;
                        }
                        
                        if (isset($image['video'])) {
                            $this->processMediaUrl($image['video'], $product->new_id, $product->created_by, 'video', $copyFiles);
                            $videoCount++;
                        }
                    }
                }
            }
        }

        $this->info("Image URLs migrated: {$imageCount}");
        $this->info("Video URLs migrated: {$videoCount}");
        $this->info("Media skipped (no user): {$skippedNoUserCount}");
    }

    private function processMediaUrl($mediaPath, $productId, $userId, $type, $copyFiles = false)
    {
        if (empty($mediaPath)) {
            return;
        }

        $newPath = null;
        
        if ($type === 'image') {
            // Extract filename from old path
            $filename = basename($mediaPath);
            
            // Create new path with user folder
            $newPath = "marketplace/product_images/{$userId}/{$filename}";
            
            // If copy-files flag is set, copy the physical image file
            if ($copyFiles) {
                $this->copyMarketplaceImage($mediaPath, $userId, $filename);
            }
            
        } elseif ($type === 'video') {
            // For videos, keep the original filename or generate new one as per your requirement
            $filename = basename($mediaPath);
            
            // Check if the filename already looks like a generated one
            if (str_contains($filename, '.mp4') && strlen($filename) > 20) {
                // It already looks like a generated name
                $newPath = "marketplace/product_files/{$userId}/{$filename}";
            } else {
                // Generate a new filename similar to your example
                $extension = pathinfo($mediaPath, PATHINFO_EXTENSION) ?: 'mp4';
                $randomName = substr(md5(uniqid() . $filename), 0, 40) . '.' . $extension;
                $newPath = "marketplace/product_files/{$userId}/{$randomName}";
                $filename = $randomName; // Update filename for copying
            }
            
            // If copy-files flag is set, copy the physical video file
            if ($copyFiles) {
                $this->copyMarketplaceVideo($mediaPath, $userId, $filename);
            }
        }

        // Insert into marketplace_product_images table
        if ($newPath) {
            DB::table('marketplace_product_images')->insert([
                'product_id' => $productId,
                'image_path' => $newPath,
                'type' => $type,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Copy marketplace image from old location to new location
     * 
     * @param string $oldImagePath The old image path/URL
     * @param int $userId The user ID
     * @param string $filename The filename
     * @return bool Success status
     */
    private function copyMarketplaceImage($oldImagePath, $userId, $filename)
    {
        try {
            // Determine source path - could be from URL or local path
            $sourcePath = null;
            $sourceFilename = basename($oldImagePath);
            
            if (!$sourceFilename) {
                $sourceFilename = $filename;
            }
            
            // Construct local source path - assuming files are in marketplace/images/
            $localSourcePath = storage_path("app/public/marketplace/images/{$sourceFilename}");
            
            // Check if file exists locally first
            if (file_exists($localSourcePath)) {
                $sourceFile = $localSourcePath;
                $sourceType = 'local';
            } else {
                // Try alternative location
                $altSourcePath = public_path("marketplace/images/{$sourceFilename}");
                if (file_exists($altSourcePath)) {
                    $sourceFile = $altSourcePath;
                    $sourceType = 'public';
                } else if (filter_var($oldImagePath, FILTER_VALIDATE_URL)) {
                    // If it's a URL and file doesn't exist locally, try to download it
                    $sourceFile = $oldImagePath;
                    $sourceType = 'remote';
                } else {
                    // Try with just the filename in marketplace/images/
                    $simpleSourcePath = storage_path("app/public/marketplace/images/{$filename}");
                    if (file_exists($simpleSourcePath)) {
                        $sourceFile = $simpleSourcePath;
                        $sourceType = 'local';
                    } else {
                        $this->warn("⚠️ Source image not found: marketplace/images/{$sourceFilename}");
                        $this->filesFailed['images']++;
                        return false;
                    }
                }
            }
            
            // Construct target path
            $targetPath = storage_path("app/public/marketplace/product_images/{$userId}/{$filename}");
            
            // Ensure target directory exists
            $targetDir = dirname($targetPath);
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            
            // Copy the file based on source type
            if ($sourceType === 'remote') {
                // Download from URL
                $fileContent = @file_get_contents($sourceFile);
                if ($fileContent === false) {
                    $this->warn("⚠️ Failed to download image from URL: {$sourceFile}");
                    $this->filesFailed['images']++;
                    return false;
                }
                
                if (file_put_contents($targetPath, $fileContent)) {
                    $this->info("✓ Downloaded image: marketplace/images/{$filename} → marketplace/product_images/{$userId}/{$filename}");
                    $this->filesCopied['images']++;
                    return true;
                } else {
                    $this->warn("⚠️ Failed to save downloaded image: {$filename}");
                    $this->filesFailed['images']++;
                    return false;
                }
            } else {
                // Copy from local file
                if (copy($sourceFile, $targetPath)) {
                    $this->info("✓ Copied image: marketplace/images/{$filename} → marketplace/product_images/{$userId}/{$filename}");
                    $this->filesCopied['images']++;
                    return true;
                } else {
                    $this->warn("⚠️ Failed to copy image: marketplace/images/{$filename}");
                    $this->filesFailed['images']++;
                    return false;
                }
            }
        } catch (\Exception $e) {
            $this->warn("⚠️ Error copying marketplace image: " . $e->getMessage());
            $this->filesFailed['images']++;
            return false;
        }
    }

    /**
     * Copy marketplace video from old location to new location
     * 
     * @param string $oldVideoPath The old video path/URL
     * @param int $userId The user ID
     * @param string $filename The filename
     * @return bool Success status
     */
    private function copyMarketplaceVideo($oldVideoPath, $userId, $filename)
    {
        try {
            // Determine source path - could be from URL or local path
            $sourcePath = null;
            
            // Extract the original filename from the old path for source lookup
            $originalFilename = basename($oldVideoPath);
            if (!$originalFilename) {
                $originalFilename = $filename;
            }
            
            // Construct local source path - assuming files are in marketplace/videos/
            $localSourcePath = storage_path("app/public/marketplace/videos/{$originalFilename}");
            
            // Check if file exists locally first
            if (file_exists($localSourcePath)) {
                $sourceFile = $localSourcePath;
                $sourceType = 'local';
            } else {
                // Try alternative location
                $altSourcePath = public_path("marketplace/videos/{$originalFilename}");
                if (file_exists($altSourcePath)) {
                    $sourceFile = $altSourcePath;
                    $sourceType = 'public';
                } else if (filter_var($oldVideoPath, FILTER_VALIDATE_URL)) {
                    // If it's a URL and file doesn't exist locally, try to download it
                    $sourceFile = $oldVideoPath;
                    $sourceType = 'remote';
                } else {
                    // Try with the current filename in marketplace/videos/
                    $simpleSourcePath = storage_path("app/public/marketplace/videos/{$filename}");
                    if (file_exists($simpleSourcePath)) {
                        $sourceFile = $simpleSourcePath;
                        $sourceType = 'local';
                    } else {
                        $this->warn("⚠️ Source video not found: marketplace/videos/{$originalFilename}");
                        $this->filesFailed['videos']++;
                        return false;
                    }
                }
            }
            
            // Construct target path
            $targetPath = storage_path("app/public/marketplace/product_files/{$userId}/{$filename}");
            
            // Ensure target directory exists
            $targetDir = dirname($targetPath);
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            
            // Copy the file based on source type
            if ($sourceType === 'remote') {
                // Download from URL (might be large, so use stream for videos)
                $fileContent = @file_get_contents($sourceFile);
                if ($fileContent === false) {
                    $this->warn("⚠️ Failed to download video from URL: {$sourceFile}");
                    $this->filesFailed['videos']++;
                    return false;
                }
                
                if (file_put_contents($targetPath, $fileContent)) {
                    $this->info("✓ Downloaded video: marketplace/videos/{$filename} → marketplace/product_files/{$userId}/{$filename}");
                    $this->filesCopied['videos']++;
                    return true;
                } else {
                    $this->warn("⚠️ Failed to save downloaded video: {$filename}");
                    $this->filesFailed['videos']++;
                    return false;
                }
            } else {
                // Copy from local file
                if (copy($sourceFile, $targetPath)) {
                    $this->info("✓ Copied video: marketplace/videos/{$originalFilename} → marketplace/product_files/{$userId}/{$filename}");
                    $this->filesCopied['videos']++;
                    return true;
                } else {
                    $this->warn("⚠️ Failed to copy video: marketplace/videos/{$originalFilename}");
                    $this->filesFailed['videos']++;
                    return false;
                }
            }
        } catch (\Exception $e) {
            $this->warn("⚠️ Error copying marketplace video: " . $e->getMessage());
            $this->filesFailed['videos']++;
            return false;
        }
    }

    private function migrateChatMessages()
    {
        $this->info('Migrating chat messages...');

        // Clear existing chat messages for migrated products
        $migratedProductIds = DB::table('marketplace_products')->pluck('id')->toArray();
        
        if (!empty($migratedProductIds)) {
            DB::table('marketplace_product_chats')
                ->whereIn('product_id', $migratedProductIds)
                ->delete();
        }

        $oldChats = DB::table('mpk_chat_messages')->get();
        $migratedCount = 0;
        $skippedNoProductCount = 0;
        $skippedNoUserCount = 0;

        foreach ($oldChats as $oldChat) {
            // Check if the product was migrated
            $productMigrated = DB::table('marketplace_products')
                ->where('id', $oldChat->p_id)
                ->exists();
            
            if (!$productMigrated) {
                $skippedNoProductCount++;
                $this->warn("Skipped chat ID {$oldChat->id} - product ID {$oldChat->p_id} not migrated");
                continue;
            }

            // Get product info
            $product = DB::table('marketplace_products')
                ->where('id', $oldChat->p_id)
                ->first();
            
            if (!$product) {
                $skippedNoProductCount++;
                continue;
            }

            // Check if all users exist
            $senderExists = DB::table('users')->where('id', $oldChat->sender_id)->exists();
            $receiverExists = DB::table('users')->where('id', $oldChat->receiver_id)->exists();
            $productOwnerExists = DB::table('users')->where('id', $product->user_id)->exists();

            if (!$senderExists || !$receiverExists || !$productOwnerExists) {
                $skippedNoUserCount++;
                $this->warn("Skipped chat ID {$oldChat->id} - one or more users don't exist");
                continue;
            }

            // Determine sent_by based on sender_id
            $sentBy = ($product->user_id == $oldChat->sender_id) ? 'seller' : 'buyer';

            // Insert into marketplace_product_chats table
            DB::table('marketplace_product_chats')->updateOrInsert(
                ['id' => $oldChat->id],
                [
                    'product_id' => $oldChat->p_id,
                    'seller_id' => $product->user_id,
                    'buyer_id' => $oldChat->sender_id,
                    'message' => $oldChat->message,
                    'sent_by' => $sentBy,
                    'read_status' => $oldChat->read_status,
                    'created_at' => $oldChat->created_at,
                    'updated_at' => $oldChat->updated_at,
                ]
            );
            
            $migratedCount++;
        }

        $this->info("Chat messages migrated: {$migratedCount}");
        $this->info("  - Skipped (no product): {$skippedNoProductCount}");
        $this->info("  - Skipped (no user): {$skippedNoUserCount}");
    }

    private function migrateWishlists()
    {
        $this->info('Migrating wishlists...');

        // Check if required tables exist
        if (!Schema::hasTable('wishlists') || !Schema::hasTable('marketplace_wishlist')) {
            $this->error('Required tables for wishlist migration do not exist!');
            return;
        }

        // Clear existing wishlist entries
        DB::table('marketplace_wishlist')->truncate();

        // Get only wishlists where user exists and product was migrated
        $validWishlists = DB::table('wishlists')
            ->join('users', 'wishlists.user_id', '=', 'users.id')
            ->join('marketplace_products', 'wishlists.product_id', '=', 'marketplace_products.id')
            ->select('wishlists.*')
            ->get();

        $migratedCount = 0;
        $skippedNoUserCount = 0;
        $skippedNoProductCount = 0;

        foreach ($validWishlists as $wishlist) {
            // Check if user exists
            $userExists = DB::table('users')->where('id', $wishlist->user_id)->exists();
            if (!$userExists) {
                $skippedNoUserCount++;
                continue;
            }

            // Check if product was migrated
            $productMigrated = DB::table('marketplace_products')
                ->where('id', $wishlist->product_id)
                ->exists();
            
            if (!$productMigrated) {
                $skippedNoProductCount++;
                continue;
            }

            // Insert into marketplace_wishlist table
            DB::table('marketplace_wishlist')->insert([
                'id' => $wishlist->id,
                'user_id' => $wishlist->user_id,
                'product_id' => $wishlist->product_id,
                'created_at' => $wishlist->created_at,
                'updated_at' => $wishlist->updated_at,
            ]);

            $migratedCount++;
        }

        $this->info("Wishlists migrated: {$migratedCount}");
        $this->info("  - Skipped (no user): {$skippedNoUserCount}");
        $this->info("  - Skipped (no product): {$skippedNoProductCount}");
    }
}