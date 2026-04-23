<?php

namespace App\Console\Commands;

use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use App\Models\Neighborhood;
use App\Models\NearbyBusinessHour;
use App\Models\NearbyBusinessGalleryImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Exception;

class FetchDelhiBusinesses extends Command
{
    /**
     * The name and signature of the console command.
     *# Fetch only salons (top 10 per neighborhood, 4+ stars)
	php artisan fetch:delhi-businesses --category=salon

	# Fetch restaurants from South Delhi
	php artisan fetch:delhi-businesses --category=restaurant --region="South Delhi"

	# Fetch all categories (top 10 per neighborhood per category)
	php artisan fetch:delhi-businesses

	# Update existing businesses
	php artisan fetch:delhi-businesses --update-existing

	# Custom settings
	php artisan fetch:delhi-businesses --max-pages=10 --delay=2
     * @var string
     */
    protected $signature = 'fetch:delhi-businesses 
                            {--category= : Filter by category slug}
                            {--region= : Filter by region name}
                            {--delay=1 : Delay between requests in seconds}
                            {--update-existing : Update existing businesses instead of skipping}
                            {--max-pages=5 : Maximum number of pages to fetch (each page ~20 results)}
                            {--source=google : Source of the data (google, yahoo, etc.)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch top 10, 4+ star Delhi business data from Google Places API per neighborhood per category';

    /**
     * Google Places API key
     */
    protected $googleApiKey = 'AIzaSyDKMOSZd7payThjGKvQDXqf45r9exzlhB8';

    /**
     * Google Places API type mapping to your categories
     */
    protected $googleTypeMapping = [
        'restaurant' => 'restaurant',
        'salon' => 'salon',
        'gym' => 'gym',
        'grocery' => 'grocery_or_supermarket',
        'pharmacy' => 'pharmacy',
        'fuel' => 'gas_station',
        'yoga' => 'yoga_studio',
        'spa' => 'spa',
        'courier' => 'courier_service',
        'car-mechanic' => 'car_repair',
        'dry-cleaner' => 'dry_cleaning',
        'cafe' => 'cafe',
        'nursery' => 'plant_nursery',
    ];

    /**
     * Minimum rating required (4 stars) - Only top rated
     */
    protected $minRating = 4;

    /**
     * Maximum number of businesses to fetch per neighborhood per category
     */
    protected $maxBusinessesPerNeighborhood = 10;

    /**
     * Maximum number of gallery images to store per business
     */
    protected $maxGalleryImages = 5;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('===================================================');
        $this->info('FETCHING TOP 10, 4+ STAR DELHI BUSINESS DATA FROM GOOGLE PLACES API');
        $this->info('===================================================');
        $this->info("Minimum Rating Required: {$this->minRating} stars");
        $this->info("Max Businesses Per Neighborhood Per Category: {$this->maxBusinessesPerNeighborhood}");
        $this->info("Max Gallery Images Per Business: {$this->maxGalleryImages}");
        $this->info("Data Source: " . strtoupper($this->option('source')));
        $this->info('===================================================');

        // Use the direct API key
        $apiKey = $this->googleApiKey;
        
        if (!$apiKey) {
            $this->error('❌ Google API key is not set in the command');
            return 1;
        }

        $this->info('✓ Google Places API key loaded successfully');

        // Get category filtering
        $categorySlug = $this->option('category');
        $selectedCategory = null;
        
        // Get all active categories from your database
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        
        if ($categories->isEmpty()) {
            $this->error('No categories found in database. Please create categories first.');
            return 1;
        }

        // Filter by specific category if provided
        if ($categorySlug) {
            $selectedCategory = $categories->firstWhere('slug', $categorySlug);
            
            if (!$selectedCategory) {
                $this->error("Category with slug '{$categorySlug}' not found.");
                $this->info("Available categories: " . $categories->pluck('slug')->implode(', '));
                return 1;
            }
            
            // Set categories to only the selected one
            $categories = collect([$selectedCategory]);
            $this->info("\n✅ Filtering to category: {$selectedCategory->name}");
        } else {
            $this->info('Found ' . $categories->count() . ' categories in database:');
            foreach ($categories as $cat) {
                $this->line("  - {$cat->name} [{$cat->slug}]");
            }
        }

        // Get Delhi neighborhoods from database
        $delhiNeighborhoods = $this->getDelhiNeighborhoods();
        
        if ($delhiNeighborhoods->isEmpty()) {
            $this->error('No Delhi neighborhoods found in database.');
            return 1;
        }

        $this->info('Found ' . $delhiNeighborhoods->count() . ' Delhi neighborhoods in database.');

        // Filter neighborhoods by region if specified
        $selectedRegion = $this->option('region');
        if ($selectedRegion) {
            $delhiNeighborhoods = $this->filterNeighborhoodsByRegion($delhiNeighborhoods, $selectedRegion);
            $this->info("Filtered to {$delhiNeighborhoods->count()} neighborhoods in {$selectedRegion}");
        }

        $this->line('');
        $this->warn('This will make real API calls to Google Places and may incur charges.');
        
        if (!$this->confirm('Do you wish to continue?')) {
            $this->info('Command cancelled.');
            return 0;
        }

        $totalStats = [
            'fetched' => 0,
            'filtered_rating' => 0,
            'stored' => 0,
            'updated' => 0,
            'skipped_no_contact' => 0,
            'skipped_duplicate' => 0,
            'failed' => 0,
            'images_downloaded' => 0
        ];

        // Process each category for all neighborhoods
        foreach ($categories as $category) {
            $this->newLine();
            $this->info("═══════════════════════════════════════════════");
            $this->info("PROCESSING CATEGORY: {$category->name}");
            $this->info("═══════════════════════════════════════════════");
            
            $categoryStats = [
                'fetched' => 0,
                'filtered_rating' => 0,
                'stored' => 0,
                'updated' => 0,
                'skipped_no_contact' => 0,
                'skipped_duplicate' => 0,
                'failed' => 0,
                'images_downloaded' => 0
            ];

            $neighborhoodCount = 0;
            $totalNeighborhoods = $delhiNeighborhoods->count();
            
            foreach ($delhiNeighborhoods as $neighborhood) {
                $neighborhoodCount++;
                $this->line("");
                $this->line("📌 [{$neighborhoodCount}/{$totalNeighborhoods}] Processing Neighborhood: {$neighborhood->name}");
                $this->line("   📍 Using primary radius: {$neighborhood->primary_radius} meters");
                
                try {
                    $result = $this->fetchBusinessesForNeighborhood($category, $neighborhood, $apiKey);
                    
                    foreach ([
                        'fetched', 'filtered_rating', 'stored', 'updated', 
                        'skipped_no_contact', 'skipped_duplicate', 'failed', 'images_downloaded'
                    ] as $key) {
                        $categoryStats[$key] += $result[$key];
                        $totalStats[$key] += $result[$key];
                    }
                    
                    $this->line("   ✓ Results - Fetched: {$result['fetched']}, Filtered (<4★): {$result['filtered_rating']}, Stored: {$result['stored']}, Updated: {$result['updated']}, Skipped (No Contact): {$result['skipped_no_contact']}, Skipped (Duplicate): {$result['skipped_duplicate']}, Images: {$result['images_downloaded']}, Failed: {$result['failed']}");
                    
                } catch (\Exception $e) {
                    $this->error("   ✗ Error processing {$neighborhood->name}: " . $e->getMessage());
                    Log::error('FetchDelhiBusinesses: Neighborhood error', [
                        'neighborhood' => $neighborhood->name,
                        'category' => $category->name,
                        'error' => $e->getMessage(),
                    ]);
                }
                
                // Delay between neighborhoods to avoid rate limiting
                $delay = $this->option('delay');
                if ($delay > 0 && $neighborhoodCount < $totalNeighborhoods) {
                    $this->line("   ⏱️  Waiting {$delay} seconds before next neighborhood...");
                    sleep($delay);
                }
            }

            // Display category summary
            $this->newLine();
            $this->table(
                ['Category', 'Fetched (4+★)', 'Filtered (<4★)', 'Stored', 'Updated', 'Skipped (No Contact)', 'Skipped (Duplicate)', 'Images', 'Failed'],
                [[
                    $category->name,
                    $categoryStats['fetched'],
                    $categoryStats['filtered_rating'],
                    $categoryStats['stored'],
                    $categoryStats['updated'],
                    $categoryStats['skipped_no_contact'],
                    $categoryStats['skipped_duplicate'],
                    $categoryStats['images_downloaded'],
                    $categoryStats['failed']
                ]]
            );
        }

        $this->newLine(2);
        $this->info('═══════════════════════════════════════════════');
        $this->info('FINAL SUMMARY - ALL DELHI NEIGHBORHOODS');
        $this->info('═══════════════════════════════════════════════');
        $this->table(
            ['Total Fetched (4+★)', 'Filtered (<4★)', 'Stored', 'Updated', 'Skipped (No Contact)', 'Skipped (Duplicate)', 'Images', 'Failed'],
            [[
                $totalStats['fetched'],
                $totalStats['filtered_rating'],
                $totalStats['stored'],
                $totalStats['updated'],
                $totalStats['skipped_no_contact'],
                $totalStats['skipped_duplicate'],
                $totalStats['images_downloaded'],
                $totalStats['failed']
            ]]
        );
        
        $this->info('');
        $this->info('✅ Top 10, 4+ star businesses have been fetched per neighborhood per category');
        $this->info('✅ All businesses stored with status=0 (pending approval)');
        $this->info("✅ Maximum {$this->maxGalleryImages} gallery images stored per business");
        $this->info('✅ Data source: ' . strtoupper($this->option('source')));
        
        return 0;
    }

    /**
     * Get Delhi neighborhoods from database
     */
    protected function getDelhiNeighborhoods()
    {
        return Neighborhood::where('city_id', 143)
            ->where('status', 1)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotNull('primary_radius')
            ->orderBy('name')
            ->get();
    }

    /**
     * Filter neighborhoods by region
     */
    protected function filterNeighborhoodsByRegion($neighborhoods, $region)
    {
        $regionKeywords = [
            'Central Delhi' => ['Connaught Place', 'Karol Bagh', 'Daryaganj', 'Paharganj', 'Chanakyapuri', 'Rajinder Nagar', 'Patel Nagar', 'Minto Road', 'Bengali Market', 'Gole Market', 'Mandir Marg', 'Baba Kharak Singh Marg'],
            'South Delhi' => ['Greater Kailash', 'Saket', 'Hauz Khas', 'Vasant Kunj', 'Vasant Vihar', 'Defence Colony', 'Lajpat Nagar', 'South Extension', 'Green Park', 'Malviya Nagar', 'Nehru Place', 'Kalkaji', 'Okhla', 'Chittaranjan Park', 'East of Kailash', 'Alaknanda', 'Pushp Vihar', 'Mehrauli', 'Chhatarpur', 'Panchsheel Enclave', 'Panchsheel Park', 'Gulmohar Park'],
            'North Delhi' => ['Civil Lines', 'Model Town', 'Kamla Nagar', 'GTB Nagar', 'Mukherjee Nagar', 'Timarpur', 'Burari', 'Jahangirpuri', 'Shalimar Bagh', 'Ashok Vihar', 'Wazirpur', 'Adarsh Nagar', 'Azadpur', 'Rohini', 'Pitampura', 'Netaji Subhash Place'],
            'East Delhi' => ['Laxmi Nagar', 'Preet Vihar', 'Shakarpur', 'Vikas Marg', 'Krishna Nagar', 'Gandhi Nagar', 'Shahdara', 'Seelampur', 'Yamuna Vihar', 'Karawal Nagar', 'Mayur Vihar', 'Patparganj', 'IP Extension', 'Vivek Vihar', 'Dilshad Garden', 'Jhilmil Colony', 'Geeta Colony', 'Anand Vihar'],
            'West Delhi' => ['Punjabi Bagh', 'Paschim Vihar', 'Madipur', 'Hari Nagar', 'Mayapuri', 'Shivaji Park', 'Ramesh Nagar', 'Rajouri Garden', 'Tagore Garden', 'Kirti Nagar', 'Moti Nagar', 'Naraina', 'Janakpuri', 'Uttam Nagar', 'Vikaspuri', 'Tilak Nagar', 'Subhash Nagar', 'Dwarka'],
            'New Delhi' => ['India Gate', 'Janpath', 'Connaught Place', 'Chanakyapuri', 'Lodhi Colony', 'Lodhi Estate', 'Jor Bagh', 'Golf Links', 'Nizamuddin', 'Sujan Singh Park', 'Bengali Market', 'Mandi House', 'Barakhamba Road', 'Parliament Street', 'Sansad Marg', 'Tolstoy Marg'],
        ];

        if (!isset($regionKeywords[$region])) {
            $this->warn("Region '{$region}' not found. Available regions: " . implode(', ', array_keys($regionKeywords)));
            return $neighborhoods;
        }

        $keywords = $regionKeywords[$region];
        
        return $neighborhoods->filter(function($neighborhood) use ($keywords) {
            foreach ($keywords as $keyword) {
                if (stripos($neighborhood->name, $keyword) !== false) {
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Fetch businesses for a specific neighborhood from Google Places
     * This is the key method that ensures per-neighborhood, per-category filtering
     */
    protected function fetchBusinessesForNeighborhood($category, $neighborhood, $apiKey)
    {
        $stats = [
            'fetched' => 0,
            'filtered_rating' => 0,
            'stored' => 0,
            'updated' => 0,
            'skipped_no_contact' => 0,
            'skipped_duplicate' => 0,
            'failed' => 0,
            'images_downloaded' => 0
        ];

        $lat = $neighborhood->latitude;
        $lng = $neighborhood->longitude;
        
        if (!$lat || !$lng) {
            $this->line("   ⚠️  No coordinates for {$neighborhood->name}");
            return $stats;
        }

        // Get the correct Google Places type for this category
        $googleType = $this->googleTypeMapping[$category->slug] ?? $category->slug;

        // Use primary radius directly (already in meters from the database)
        $radiusInMeters = $neighborhood->primary_radius;
        
        // Ensure minimum radius
        $minRadiusMeters = 1000;
        if ($radiusInMeters < $minRadiusMeters) {
            $originalRadius = $radiusInMeters;
            $radiusInMeters = $minRadiusMeters;
            $this->line("   ⚠️  Radius {$originalRadius}m is too small. Using minimum radius: {$radiusInMeters}m");
        }

        $this->line("   🔍 Searching for: {$googleType} with radius: {$radiusInMeters}m");

        // Fetch all businesses of this type in this neighborhood
        $businessesData = $this->fetchFromGooglePlaces(
            $googleType, 
            $lat, 
            $lng, 
            $radiusInMeters,
            $apiKey
        );

        if (empty($businessesData)) {
            $this->line("   ℹ️  No businesses found for this neighborhood");
            return $stats;
        }

        $totalFetched = count($businessesData);
        $stats['fetched'] = $totalFetched;
        $this->line("   📊 Found " . $totalFetched . " total businesses");
        
        // ===================================================
        // CRITICAL: Filter and sort businesses by rating
        // Only keep 4+ star businesses and take top 10
        // This ensures per-neighborhood, per-category filtering
        // ===================================================
        $businessesData = collect($businessesData)
            // Step 1: Filter businesses with rating >= 4
            ->filter(function($business) {
                return isset($business['rating']) && $business['rating'] >= $this->minRating;
            })
            // Step 2: Sort by rating (highest first) and then by number of reviews
            ->sortByDesc(function($business) {
                // Create a composite score: rating first, then review count
                $rating = $business['rating'] ?? 0;
                $reviews = $business['total_ratings'] ?? 0;
                // Format as string for proper sorting: "4.9-1000" will come before "4.9-500"
                return sprintf("%01.1f-%010d", $rating, $reviews);
            })
            // Step 3: Take only top 10 businesses for this neighborhood/category
            ->take($this->maxBusinessesPerNeighborhood)
            // Step 4: Reset array keys
            ->values()
            ->toArray();

        // Calculate statistics
        $filteredCount = count($businessesData);
        $stats['filtered_rating'] = $totalFetched - $filteredCount;
        $stats['fetched'] = $filteredCount;

        $this->line("   ⭐ Found {$filteredCount} businesses with {$this->minRating}+ stars");
        
        if ($filteredCount == 0) {
            $this->line("   ℹ️  No businesses with {$this->minRating}+ stars found");
            return $stats;
        }

        // Display the top businesses with their ratings
        $this->line("   📋 Top " . min($filteredCount, $this->maxBusinessesPerNeighborhood) . " businesses (max {$this->maxBusinessesPerNeighborhood}):");
        foreach ($businessesData as $index => $business) {
            $position = $index + 1;
            $rating = $business['rating'] ?? 'N/A';
            $reviews = $business['total_ratings'] ?? 0;
            $this->line("      #{$position}: {$business['name']} - ⭐ {$rating} ({$reviews} reviews)");
        }
        
        // Process each business
        $businessCount = 0;
        foreach ($businessesData as $businessData) {
            $businessCount++;
            $rating = $businessData['rating'] ?? 0;
            
            try {
                $this->line("      ⚙️  Processing business {$businessCount}/{$filteredCount}: {$businessData['name']}");
                
                // Fetch additional details
                $placeDetails = $this->fetchPlaceDetails($businessData['place_id'], $apiKey);
                
                if ($placeDetails) {
                    $businessData = array_merge($businessData, $placeDetails);
                }
                
                // Check contact information
                $this->line("        📞 Phone: " . ($businessData['phone'] ?? 'Not available'));
                $this->line("        🌐 Website: " . ($businessData['website'] ?? 'Not available'));
                
                // Store or update the business
                $result = $this->storeOrUpdateBusiness($businessData, $category, $neighborhood);
                
                if (is_array($result)) {
                    if ($result['status'] === 'stored') {
                        $stats['stored']++;
                        $stats['images_downloaded'] += $result['images_downloaded'] ?? 0;
                        $this->line("        ✅ Stored successfully with {$result['images_downloaded']} images");
                    } elseif ($result['status'] === 'updated') {
                        $stats['updated']++;
                        $stats['images_downloaded'] += $result['images_downloaded'] ?? 0;
                        $this->line("        🔄 Updated successfully with {$result['images_downloaded']} images");
                    }
                } elseif ($result === 'skipped_duplicate') {
                    $stats['skipped_duplicate']++;
                    $this->line("        ⏭️  Skipped (duplicate business)");
                } elseif ($result === 'skipped_no_contact') {
                    $stats['skipped_no_contact']++;
                    $this->line("        ⏭️  Skipped (no contact information)");
                }
                
            } catch (\Exception $e) {
                $stats['failed']++;
                $this->error("        ❌ Failed: " . $e->getMessage());
                Log::error('FetchDelhiBusinesses: Store error', [
                    'business' => $businessData['name'] ?? 'Unknown',
                    'neighborhood' => $neighborhood->name,
                    'category' => $category->name,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $stats;
    }

    /**
     * Fetch from Google Places API with pagination
     */
    protected function fetchFromGooglePlaces($type, $lat, $lng, $radius, $apiKey)
    {
        $maxPages = $this->option('max-pages');
        $allBusinesses = [];
        $nextPageToken = null;
        $pageCount = 0;
        
        do {
            try {
                $params = [
                    'location' => "{$lat},{$lng}",
                    'radius' => $radius,
                    'type' => $type,
                    'key' => $apiKey,
                ];
                
                if ($nextPageToken) {
                    $params['pagetoken'] = $nextPageToken;
                    $this->line("      ⏱️  Waiting for next page token...");
                    sleep(2);
                }
                
                $response = Http::timeout(15)->get('https://maps.googleapis.com/maps/api/place/nearbysearch/json', $params);
                
                if ($response->failed()) {
                    $this->error('   ❌ Google Places API error: HTTP ' . $response->status());
                    break;
                }

                $data = $response->json();
                
                if ($data['status'] !== 'OK' && $data['status'] !== 'ZERO_RESULTS') {
                    $this->warn('   ⚠️  Google Places API returned: ' . $data['status']);
                    break;
                }

                if ($data['status'] === 'ZERO_RESULTS') {
                    break;
                }

                if (!empty($data['results'])) {
                    $pageCount++;
                    $this->line("      Page {$pageCount}: Found " . count($data['results']) . " businesses");
                    
                    foreach ($data['results'] as $place) {
                        $allBusinesses[] = [
                            'place_id' => $place['place_id'],
                            'name' => $place['name'],
                            'address' => $place['vicinity'] ?? ($place['formatted_address'] ?? ''),
                            'latitude' => $place['geometry']['location']['lat'] ?? null,
                            'longitude' => $place['geometry']['location']['lng'] ?? null,
                            'rating' => $place['rating'] ?? null,
                            'total_ratings' => $place['user_ratings_total'] ?? 0,
                            'price_level' => $place['price_level'] ?? null,
                            'types' => $place['types'] ?? [],
                            'photos' => $place['photos'] ?? [],
                        ];
                    }
                    
                    $nextPageToken = $data['next_page_token'] ?? null;
                } else {
                    break;
                }
                
            } catch (\Exception $e) {
                $this->error('   ❌ Google Places API error: ' . $e->getMessage());
                Log::error('Google Places API error', ['error' => $e->getMessage()]);
                break;
            }
            
        } while ($nextPageToken && $pageCount < $maxPages);
        
        if ($nextPageToken && $pageCount >= $maxPages) {
            $this->line("      ⚠️  Stopped after {$pageCount} pages (max pages limit reached).");
        }
        
        $this->line("   ✅ Total unique businesses fetched: " . count($allBusinesses));
        
        return $allBusinesses;
    }

    /**
     * Fetch place details including phone, website, and photos
     */
    protected function fetchPlaceDetails($placeId, $apiKey)
    {
        try {
            $response = Http::get('https://maps.googleapis.com/maps/api/place/details/json', [
                'place_id' => $placeId,
                'fields' => 'formatted_phone_number,international_phone_number,website,photos,name,editorial_summary',
                'key' => $apiKey,
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                
                if ($data['status'] === 'OK') {
                    $result = $data['result'] ?? [];
                    
                    $phone = $result['formatted_phone_number'] ?? $result['international_phone_number'] ?? null;
                    $website = $result['website'] ?? null;
                    
                    return [
                        'phone' => $phone,
                        'website' => $website,
                        'photos' => $result['photos'] ?? [],
                    ];
                }
            }
        } catch (\Exception $e) {
            $this->warn("      ⚠️  Failed to fetch place details: " . $e->getMessage());
        }
        
        return [];
    }

    /**
     * Download and store business image from Google Places
     */
    protected function downloadAndStoreImage($photoReference, $apiKey, $businessId, $type = 'featured')
    {
        try {
            $photoUrl = "https://maps.googleapis.com/maps/api/place/photo";
            $maxWidth = 1200;
            
            $response = Http::get($photoUrl, [
                'maxwidth' => $maxWidth,
                'photo_reference' => $photoReference,
                'key' => $apiKey,
            ]);
            
            if ($response->failed()) {
                $this->warn("        ⚠️  Failed to download image: HTTP " . $response->status());
                return null;
            }
            
            $imageContent = $response->body();
            $extension = 'jpg';
            $filename = $businessId . '_' . time() . '_' . Str::random(10) . '.' . $extension;
            
            if ($type === 'featured') {
                $path = 'nearby/businesses/featured/' . $filename;
            } else {
                $path = 'nearby/businesses/gallery/' . $filename;
            }
            
            $stored = Storage::disk('public')->put($path, $imageContent);
            
            if ($stored) {
                $this->line("        💾 Image stored: {$path}");
                return $path;
            }
            
        } catch (\Exception $e) {
            $this->warn("        ⚠️  Error downloading image: " . $e->getMessage());
        }
        
        return null;
    }

   
    /**
	 * Store or update business in database
	 */
	protected function storeOrUpdateBusiness($data, $category, $neighborhood)
	{
		$source = $this->option('source');
		
		if (empty($data['name'])) {
			throw new \Exception("Business name is required");
		}

		// Check if at least one contact field is present
		$hasContact = !empty($data['phone']) || !empty($data['email']) || !empty($data['website']);
		
		if (!$hasContact) {
			$this->line("        ⚠️  No contact information found - skipping");
			return 'skipped_no_contact';
		}

		// Check for existing business - per neighborhood to avoid duplicates
		$existing = NearbyBusiness::where('name', $data['name'])
			->where('neighborhood_id', $neighborhood->id)
			->first();
		
		if ($existing) {
			// Always update rating and total_ratings for existing businesses
			$ratingUpdated = false;
			$updateRatingData = [];
			
			// Check if rating needs to be updated
			if (isset($data['rating']) && $existing->rating != $data['rating']) {
				$updateRatingData['rating'] = $data['rating'];
				$ratingUpdated = true;
				$this->line("        📊 Updating rating: {$existing->rating} → {$data['rating']}");
			}
			
			// Check if total_ratings needs to be updated
			if (isset($data['total_ratings']) && $existing->total_ratings != $data['total_ratings']) {
				$updateRatingData['total_ratings'] = $data['total_ratings'];
				$ratingUpdated = true;
				$this->line("        📊 Updating total ratings: {$existing->total_ratings} → {$data['total_ratings']}");
			}
			
			// If rating data needs to be updated
			if ($ratingUpdated) {
				try {
					DB::beginTransaction();
					$existing->update($updateRatingData);
					DB::commit();
					$this->line("        ✅ Rating information updated successfully");
					
					// Return updated status even if we only updated ratings
					if (!$this->option('update-existing')) {
						return [
							'status' => 'updated',
							'images_downloaded' => 0,
						];
					}
				} catch (\Exception $e) {
					DB::rollBack();
					$this->error("        ❌ Failed to update rating: " . $e->getMessage());
					// Continue to full update if update-existing is enabled
					if (!$this->option('update-existing')) {
						return 'skipped_duplicate';
					}
				}
			} else {
				$this->line("        ℹ️  Rating information is already up to date");
			}
			
			// If update-existing flag is set, do full update
			if ($this->option('update-existing')) {
				return $this->updateBusiness($existing, $data, $category, $neighborhood, $source);
			}
			
			// If we only updated ratings, return updated status
			if ($ratingUpdated) {
				return [
					'status' => 'updated',
					'images_downloaded' => 0,
				];
			}
			
			return 'skipped_duplicate';
		}

		// Create new business (existing code remains the same)
		$userId = $this->getValidUserId() ?? 1;
		$subcategoryId = $this->getRandomSubcategory($category->id);
		
		DB::beginTransaction();
		
		try {
			$businessData = [
				'user_id' => $userId,
				'category_id' => $category->id,
				'subcategory_id' => $subcategoryId,
				'neighborhood_id' => $neighborhood->id,
				'name' => $data['name'],
				'owner_name' => null,
				'slug' => Str::slug($data['name'] . '-' . uniqid()),
				'description' => $this->generateDescription($data, $category),
				'address' => $data['address'] ?? ($neighborhood->geo_address ?? $neighborhood->name . ', Delhi'),
				'latitude' => $data['latitude'] ?? $neighborhood->latitude,
				'longitude' => $data['longitude'] ?? $neighborhood->longitude,
				'phone' => $data['phone'] ?? null,
				'email' => $data['email'] ?? null,
				'website' => $data['website'] ?? null,
				'timing' => $this->generateTimingString(),
				'rating' => $data['rating'] ?? null,
				'total_ratings' => $data['total_ratings'] ?? 0,
				'price_level' => $data['price_level'] ?? null,
				'source' => $source,
				'featured_image' => null,
				'status' => 0,
				'rejected' => 0,
				'active_status' => 1,
				'created_by_type' => 'admin',
				'approved_at' => null,
				'approved_by' => null,
				'rejection_reason' => null,
			];
			
			$business = NearbyBusiness::create($businessData);
			
			if (!$business || !$business->id) {
				throw new \Exception("Failed to create business record");
			}
			
			$this->line("        Business created with ID: {$business->id}");
			
			$imagesDownloaded = 0;
			
			if (!empty($data['photos'])) {
				$photoReference = $data['photos'][0]['photo_reference'] ?? null;
				
				if ($photoReference) {
					$this->line("        Downloading featured image...");
					$featuredPath = $this->downloadAndStoreImage(
						$photoReference, 
						$this->googleApiKey, 
						$business->id, 
						'featured'
					);
					
					if ($featuredPath) {
						$business->featured_image = $featuredPath;
						$business->save();
						$imagesDownloaded++;
						$this->line("        ✅ Featured image saved");
					}
				}
				
				// Download gallery images (max 5)
				$galleryCount = 0;
				$maxGalleryImages = $this->maxGalleryImages;
				
				foreach ($data['photos'] as $index => $photo) {
					// Skip the first photo if it was used as featured
					if ($index == 0 && !empty($featuredPath)) continue;
					
					// Stop if we've reached the maximum number of gallery images
					if ($galleryCount >= $maxGalleryImages) break;
					
					$photoReference = $photo['photo_reference'] ?? null;
					
					if ($photoReference) {
						$this->line("        Downloading gallery image " . ($galleryCount + 1) . "...");
						$galleryPath = $this->downloadAndStoreImage(
							$photoReference,
							$this->googleApiKey,
							$business->id,
							'gallery'
						);
						
						if ($galleryPath) {
							NearbyBusinessGalleryImage::create([
								'business_id' => $business->id,
								'image_path' => $galleryPath,
								'sort_order' => $galleryCount
							]);
							$galleryCount++;
							$imagesDownloaded++;
							$this->line("        ✅ Gallery image saved");
						}
					}
				}
			}
			
			$this->createDefaultBusinessHours($business);
			
			DB::commit();
			
			return [
				'status' => 'stored',
				'images_downloaded' => $imagesDownloaded,
			];
			
		} catch (\Exception $e) {
			DB::rollBack();
			throw $e;
		}
	}

    /**
	 * Update existing business
	 */
	protected function updateBusiness($business, $data, $category, $neighborhood, $source)
	{
		DB::beginTransaction();
		
		try {
			$imagesDownloaded = 0;
			
			// Log rating changes before update
			if (isset($data['rating']) && $business->rating != $data['rating']) {
				$this->line("        📊 Updating rating: {$business->rating} → {$data['rating']}");
			}
			if (isset($data['total_ratings']) && $business->total_ratings != $data['total_ratings']) {
				$this->line("        📊 Updating total ratings: {$business->total_ratings} → {$data['total_ratings']}");
			}
			
			$updateData = [
				'category_id' => $category->id,
				'description' => $this->generateDescription($data, $category),
				'address' => $data['address'] ?? $business->address,
				'latitude' => $data['latitude'] ?? $business->latitude,
				'longitude' => $data['longitude'] ?? $business->longitude,
				'phone' => $data['phone'] ?? $business->phone,
				'email' => $data['email'] ?? $business->email,
				'website' => $data['website'] ?? $business->website,
				'rating' => $data['rating'] ?? $business->rating,
				'total_ratings' => $data['total_ratings'] ?? $business->total_ratings,
				'price_level' => $data['price_level'] ?? $business->price_level,
				'source' => $source,
				'updated_at' => now(),
			];
			
			if (empty($business->featured_image) && !empty($data['photos'])) {
				$photoReference = $data['photos'][0]['photo_reference'] ?? null;
				
				if ($photoReference) {
					$this->line("        Downloading featured image for update...");
					$featuredPath = $this->downloadAndStoreImage(
						$photoReference, 
						$this->googleApiKey, 
						$business->id, 
						'featured'
					);
					
					if ($featuredPath) {
						$updateData['featured_image'] = $featuredPath;
						$imagesDownloaded++;
						$this->line("        ✅ Featured image saved");
					}
				}
			}
			
			$business->update($updateData);
			
			if (!empty($data['photos'])) {
				$existingGalleryCount = $business->galleryImages()->count();
				
				// Only add more images if we have less than the maximum
				if ($existingGalleryCount < $this->maxGalleryImages) {
					$needed = $this->maxGalleryImages - $existingGalleryCount;
					$galleryCount = 0;
					
					foreach ($data['photos'] as $index => $photo) {
						if ($galleryCount >= $needed) break;
						
						// Skip the first photo if it was used as featured in this update
						if ($index == 0 && isset($featuredPath)) continue;
						
						$photoReference = $photo['photo_reference'] ?? null;
						
						if ($photoReference) {
							$this->line("        Downloading gallery image for update...");
							$galleryPath = $this->downloadAndStoreImage(
								$photoReference,
								$this->googleApiKey,
								$business->id,
								'gallery'
							);
							
							if ($galleryPath) {
								NearbyBusinessGalleryImage::create([
									'business_id' => $business->id,
									'image_path' => $galleryPath,
									'sort_order' => $existingGalleryCount + $galleryCount
								]);
								$galleryCount++;
								$imagesDownloaded++;
								$this->line("        ✅ Gallery image saved");
							}
						}
					}
				}
			}
			
			DB::commit();
			
			return [
				'status' => 'updated',
				'images_downloaded' => $imagesDownloaded,
			];
			
		} catch (\Exception $e) {
			DB::rollBack();
			throw $e;
		}
	}

    /**
     * Generate description from Google Places data (without rating and reviews)
     */
    protected function generateDescription($data, $category)
    {
        $parts = [];
        
        $parts[] = $data['name'] . ' is a ' . $category->name . ' located in Delhi.';
        
        // Removed rating and reviews count from description
        
        if (!empty($data['price_level'])) {
            $priceSymbols = str_repeat('₹', $data['price_level']);
            $parts[] = "Price level: {$priceSymbols}";
        }
        
        if (!empty($data['types'])) {
            $relevantTypes = array_slice($data['types'], 0, 3);
            // Clean up type names (remove underscores, capitalize)
            $cleanTypes = array_map(function($type) {
                return ucwords(str_replace('_', ' ', $type));
            }, $relevantTypes);
            $parts[] = "Services: " . implode(', ', $cleanTypes);
        }
        
        return implode(' ', $parts);
    }

    /**
     * Get a valid user ID from the system
     */
    protected function getValidUserId()
    {
        $admin = DB::table('admins')->first();
        if ($admin) {
            return $admin->id;
        }
        
        $user = DB::table('users')->first();
        if ($user) {
            return $user->id;
        }
        
        return 1;
    }

    /**
     * Get random subcategory for a category
     */
    protected function getRandomSubcategory($categoryId)
    {
        $subcategories = NearbyBusinessSubcategory::where('category_id', $categoryId)
            ->where('status', 1)
            ->pluck('id')
            ->toArray();
        
        return empty($subcategories) ? null : $subcategories[array_rand($subcategories)];
    }

    /**
     * Generate timing string
     */
    protected function generateTimingString()
    {
        $templates = [
            'Mon-Sat: 9:00 AM - 9:00 PM, Sun: Closed',
            'Mon-Sun: 10:00 AM - 10:00 PM',
            'Mon-Fri: 9:00 AM - 8:00 PM, Sat-Sun: 10:00 AM - 6:00 PM',
            'Open 24/7',
            'Hours may vary',
        ];
        
        return $templates[array_rand($templates)];
    }

    /**
     * Create default business hours
     */
    protected function createDefaultBusinessHours($business)
    {
        $days = [0, 1, 2, 3, 4, 5, 6];
        $count = 0;

        foreach ($days as $day) {
            try {
                if ($day == 0) {
                    NearbyBusinessHour::create([
                        'business_id' => $business->id,
                        'day_of_week' => $day,
                        'is_closed' => true,
                        'is_24_hours' => false,
                        'open_time' => null,
                        'close_time' => null,
                        'break_start' => null,
                        'break_end' => null,
                        'slot_duration' => 60,
                        'max_advance_booking_days' => 30,
                        'notes' => null,
                    ]);
                } else {
                    NearbyBusinessHour::create([
                        'business_id' => $business->id,
                        'day_of_week' => $day,
                        'is_closed' => false,
                        'is_24_hours' => false,
                        'open_time' => '09:00',
                        'close_time' => '21:00',
                        'break_start' => null,
                        'break_end' => null,
                        'slot_duration' => 60,
                        'max_advance_booking_days' => 30,
                        'notes' => null,
                    ]);
                }
                $count++;
            } catch (\Exception $e) {
                $this->error("        Failed to create business hours for day {$day}: " . $e->getMessage());
            }
        }
        
        return $count;
    }
}