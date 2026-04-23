<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessOffer;
use App\Models\NearbyBusinessRating;
use App\Models\NearbyBusinessReview;
use App\Models\NearbyBusinessDocument;
use App\Models\NearbyBusinessGalleryImage;
use App\Models\NearbyDocumentType;
use App\Models\NearbyBusinessMenu;
use App\Models\NearbyBusinessMenuCategory;
use App\Models\NearbyBusinessRate;
use App\Models\NearbyBusinessTariff;
use App\Models\NearbyBusinessHour;
use App\Models\NearbyBusinessSpecialHour;
use App\Models\NearbyOfferImage;
use App\Models\Neighborhood;
use App\Models\Admin;
use App\Models\Notification;
use App\Services\MailService;
use App\Models\NearbySponsorBanner;
use App\Models\NearbySponsorBannerImage;
use App\Models\DefaultNearbyNeighborhood;
use App\Models\NearbyBusinessSave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NearbyController extends Controller
{
    /**
     * Get all categories with subcategories.
     */
    public function getCategories(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $limit = $request->input('limit', 10);
        $user = Auth::user();

        // Get allowed neighborhood IDs
        $allowedNeighborhoodIds = $this->getAllowedNeighborhoodIds($user);

        // Get active sponsor banners filtered by neighborhoods
        $sponsorBanners = NearbySponsorBanner::with(['business', 'images'])
            ->active()
            ->whereHas('business', function ($q) use ($allowedNeighborhoodIds) {
                $q->where('status', 1)
                  ->where('active_status', 1)
                  ->whereIn('neighborhood_id', $allowedNeighborhoodIds);
            })
            ->orderBy('priority', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($banner) {
                return [
                    'id' => $banner->id,
                    'title' => $banner->title,
                    'description' => $banner->description,
                    'business' => [
                        'id' => $banner->business->id,
                        'name' => $banner->business->name,
                        'slug' => $banner->business->slug
                    ],
                    'images' => $banner->images->map(function ($img) {
                        return [
                            'id' => $img->id,
                            'url' => $img->image_url,
                            'is_primary' => $img->is_primary,
                            'sort_order' => $img->sort_order
                        ];
                    }),
                    'start_date' => $banner->start_date->format('Y-m-d'),
                    'end_date' => $banner->end_date->format('Y-m-d')
                ];
            });

        // Get all featured offers filtered by neighborhoods
        $allOffers = NearbyBusinessOffer::with(['business.ratings', 'business.reviews', 'business.category', 'business.neighborhood', 'images'])
            ->whereHas('business', function ($q) use ($allowedNeighborhoodIds) {
                $q->where('status', 1)
                  ->where('active_status', 1)
                  ->whereIn('neighborhood_id', $allowedNeighborhoodIds);
            })
            ->valid()
            ->where('discount_type', 'percentage')
            ->orderBy('featured', 'desc')
            ->orderBy('priority', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($offer) use ($latitude, $longitude) {
                $business = $offer->business;
                $distance = null;

                if ($latitude && $longitude && $business->latitude && $business->longitude) {
                    $distance = $this->calculateDistance(
                        $latitude,
                        $longitude,
                        $business->latitude,
                        $business->longitude
                    );
                }

                return [
                    'id' => $offer->id,
                    'title' => $offer->title,
                    'description' => $offer->description,
                    'discount_type' => $offer->discount_type,
                    'discount_value' => $offer->discount_value,
                    'discount_display' => $offer->discount_display,
                    'valid_from' => $offer->valid_from?->format('Y-m-d'),
                    'valid_to' => $offer->valid_to?->format('Y-m-d'),
                    'images' => $offer->images->map(function ($img) {
                        return [
                            'id' => $img->id,
                            'url' => asset('storage/' . $img->image_path),
                            'sort_order' => $img->sort_order
                        ];
                    }),
                    'business' => [
                        'id' => $business->id,
                        'name' => $business->name,
                        'slug' => $business->slug,
                        'address' => $business->address,
                        'phone' => $business->phone,
                        'featured_image' => $business->featured_image_url,
                        'average_rating' => round($business->average_rating, 1),
                        'reviews_count' => $business->reviews_count,
                        'distance' => $distance ? round($distance, 2) : null,
                        'distance_text' => $distance ? round($distance, 1) . ' km away' : null,
                        'neighborhood' => $business->neighborhood ? $business->neighborhood->name : null
                    ],
                    'category' => [
                        'id' => $business->category->id,
                        'name' => $business->category->name,
                        'slug' => $business->category->slug
                    ]
                ];
            });

        // Get categories with business count
        $categories = NearbyBusinessCategory::with([
            'subcategories' => function ($q) {
                $q->where('status', 1)->orderBy('name');
            }
        ])
            ->where('status', 1)
            ->orderBy('name')
            ->get()
            ->map(function ($category) use ($allowedNeighborhoodIds) {
                $businessCount = NearbyBusiness::where('category_id', $category->id)
                    ->where('status', 1)
                    ->where('active_status', 1)
                    ->whereIn('neighborhood_id', $allowedNeighborhoodIds)
                    ->count();

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'icon' => $category->icon_url,
                    'description' => $category->description,
                    'synonyms' => $category->synonym_array,
                    'business_count' => $businessCount,
                    'subcategories' => $category->subcategories->map(function ($sub) use ($allowedNeighborhoodIds) {
                        $subBusinessCount = NearbyBusiness::where('subcategory_id', $sub->id)
                            ->where('status', 1)
                            ->where('active_status', 1)
                            ->whereIn('neighborhood_id', $allowedNeighborhoodIds)
                            ->count();

                        return [
                            'id' => $sub->id,
                            'name' => $sub->name,
                            'slug' => $sub->slug,
                            'icon' => $sub->icon_url,
                            'synonyms' => $sub->synonym_array,
                            'business_count' => $subBusinessCount
                        ];
                    })
                ];
            });

        $userNeighborhood = $user && $user->neighborhood ? $user->neighborhood->name : null;

        // Get recent 5 bookmarked businesses for authenticated user
        $bookmarkList = collect([]);
        if ($user) {
            $bookmarkedIds = DB::table('nearby_business_saves')
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->pluck('business_id')
                ->toArray();

            if (!empty($bookmarkedIds)) {
                $bookmarkList = NearbyBusiness::with(['category', 'neighborhood'])
                    ->whereIn('id', $bookmarkedIds)
                    ->where('status', 1)
                    ->where('active_status', 1)
                    ->get()
                    ->map(function ($business) use ($latitude, $longitude) {
                        $distance = null;
                        if ($latitude && $longitude && $business->latitude && $business->longitude) {
                            $distance = $this->calculateDistance(
                                $latitude,
                                $longitude,
                                $business->latitude,
                                $business->longitude
                            );
                        }

                        return [
                            'id' => $business->id,
                            'name' => $business->name,
                            'slug' => $business->slug,
                            'address' => $business->address,
                            'featured_image' => $business->featured_image_url,
                            'average_rating' => round($business->average_rating, 1),
                            'reviews_count' => $business->reviews_count,
                            'distance' => $distance ? round($distance, 2) : null,
                            'distance_text' => $distance ? round($distance, 1) . ' km away' : null,
                            'category' => $business->category ? [
                                'id' => $business->category->id,
                                'name' => $business->category->name,
                                'slug' => $business->category->slug
                            ] : null,
                            'neighborhood' => $business->neighborhood ? $business->neighborhood->name : null
                        ];
                    });
            }
        }

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Categories fetched successfully',
            'user_neighborhood' => $userNeighborhood,
            'data' => [
                'sponsor_banners' => $sponsorBanners,
                'offers' => $allOffers,
                'categories' => $categories,
                'bookmark_list' => $bookmarkList
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get allowed neighborhood IDs for the user (own + nearby + default nearby)
     */
    private function getAllowedNeighborhoodIds($user)
    {
        $neighborhoodIds = [];

        if (!$user || !$user->neighborhood_id) {
            return $neighborhoodIds;
        }

        // Add user's primary neighborhood
        $neighborhoodIds[] = $user->neighborhood_id;

        // Add user's nearby neighborhoods (status = 1)
        $userNearbyIds = $user->nearbyNeighborhoods()
            ->where('status', 1)
            ->pluck('neighborhood_id')
            ->toArray();
        $neighborhoodIds = array_merge($neighborhoodIds, $userNearbyIds);

        // Add default nearby neighborhoods for user's primary neighborhood
        $defaultNearbyIds = DefaultNearbyNeighborhood::where('neighborhood_id', $user->neighborhood_id)
            ->pluck('default_nearby_neighborhood_id')
            ->toArray();
        $neighborhoodIds = array_merge($neighborhoodIds, $defaultNearbyIds);

        return array_unique($neighborhoodIds);
    }

    /**
     * Helper: Calculate distance between two coordinates in kilometers.
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earthRadius * $c;

        return $distance;
    }

    /**
     * Get business reviews (old endpoint for backward compatibility).
     */
    public function getBusinessReviews(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        return $this->getReviewsWithDetails($request, $request->id);
    }

    /**
     * Search businesses by name or keyword.
     */
    public function searchBusinesses(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:2',
            'category_id' => 'nullable|exists:nearby_business_categories,id',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'radius' => 'nullable|numeric|min:1|max:50',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $user = Auth::user();
        $searchQuery = $request->input('query');
        $allowedNeighborhoodIds = $this->getAllowedNeighborhoodIds($user);

        $query = NearbyBusiness::with(['category', 'subcategory', 'neighborhood'])
            ->where('status', 1)
            ->where('active_status', 1);

        // Filter by allowed neighborhoods
        if (!empty($allowedNeighborhoodIds)) {
            $query->whereIn('neighborhood_id', $allowedNeighborhoodIds);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $query->where(function ($q) use ($searchQuery) {
            $q->where('name', 'like', "%{$searchQuery}%")
                ->orWhere('slug', 'like', "%{$searchQuery}%")
                ->orWhere('description', 'like', "%{$searchQuery}%")
                ->orWhere('address', 'like', "%{$searchQuery}%");
        });

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $radius = $request->get('radius', 10);
            $businesses = $this->getNearbyBusinesses(
                $request->latitude,
                $request->longitude,
                $radius,
                $query
            );

            $formatted = $this->formatBusinessList($businesses, $user);

            $response = [
                'status' => true,
                'code' => 200,
                'message' => 'Businesses found',
                'data' => [
                    'current_page' => 1,
                    'data' => $formatted,
                    'total' => $formatted->count(),
                    'per_page' => $formatted->count(),
                    'last_page' => 1
                ]
            ];

            $encrypted = Crypt::encrypt(json_encode($response, JSON_PRESERVE_ZERO_FRACTION));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);
        }

        $limit = $request->get('limit', 15);
        $businesses = $query->paginate($limit);

        $formatted = $this->formatBusinessList($businesses->items(), $user);

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Businesses found',
            'data' => [
                'current_page' => $businesses->currentPage(),
                'data' => $formatted,
                'total' => $businesses->total(),
                'per_page' => $businesses->perPage(),
                'last_page' => $businesses->lastPage()
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response, JSON_PRESERVE_ZERO_FRACTION));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get businesses by category or subcategory with new features.
     */
    public function getBusinesses(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required_without:subcategory_id|exists:nearby_business_categories,id',
            'subcategory_id' => 'required_without:category_id|exists:nearby_business_subcategories,id',
            'neighborhood_id' => 'nullable|exists:neighborhoods,id',
            'nearby' => 'nullable|boolean',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'radius' => 'nullable|numeric|min:1|max:50',
            'sort_by' => 'nullable|in:rating,newest,name,distance,popular',
            'filter_by' => 'nullable|array',
            'filter_by.open_now' => 'nullable|boolean',
            'filter_by.has_offers' => 'nullable|boolean',
            'filter_by.min_rating' => 'nullable|numeric|min:1|max:5',
            'filter_by.price_range' => 'nullable|array',
            'filter_by.price_range.min' => 'nullable|numeric',
            'filter_by.price_range.max' => 'nullable|numeric',
            'filter_by.amenities' => 'nullable|array',
            'filter_by.amenities.*' => 'string',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $user = Auth::user();
        $allowedNeighborhoodIds = $this->getAllowedNeighborhoodIds($user);

        $query = NearbyBusiness::with([
            'category',
            'subcategory',
            'neighborhood',
            'activeOffers' => function ($q) {
                $q->latest()->limit(3);
            },
            'businessHours'
        ])
            ->where('status', 1)
            ->where('active_status', 1);

        // Filter by category or subcategory
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }

        // Apply advanced filters
        if ($request->has('filter_by')) {
            $filters = $request->filter_by;

            if (!empty($filters['open_now'])) {
                $query->openNow();
            }

            if (!empty($filters['has_offers'])) {
                $query->has('activeOffers', '>', 0);
            }

            if (!empty($filters['min_rating'])) {
                $query->having('average_rating', '>=', $filters['min_rating']);
            }
        }

        // Filter by neighborhood
        if ($request->filled('neighborhood_id')) {
            $query->where('neighborhood_id', $request->neighborhood_id);
        } elseif ($user && $request->boolean('nearby', true)) {
            // Use allowed neighborhoods (own + nearby + default nearby)
            if (!empty($allowedNeighborhoodIds)) {
                $query->whereIn('neighborhood_id', $allowedNeighborhoodIds);
            }
        } elseif ($request->filled('latitude') && $request->filled('longitude')) {
            // Location-based search
            $radius = $request->get('radius', 10);
            $businesses = $this->getNearbyBusinesses(
                $request->latitude,
                $request->longitude,
                $radius,
                $query
            );

            // Apply sorting for distance
            if ($request->get('sort_by') == 'distance') {
                $businesses = $businesses->sortBy('distance');
            }

            $formatted = $this->formatBusinessList($businesses, $user);

            $response = [
                'status' => true,
                'code' => 200,
                'message' => 'Businesses fetched successfully',
                'data' => $formatted
            ];

            $encrypted = Crypt::encrypt(json_encode($response, JSON_PRESERVE_ZERO_FRACTION));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);
        }

        // Apply sorting
        switch ($request->get('sort_by', 'newest')) {
            case 'rating':
                $query->withAvg('ratings as avg_rating', 'rating_value')
                    ->orderBy('avg_rating', 'desc');
                break;
            case 'name':
                $query->orderBy('name');
                break;
            case 'popular':
                $query->withCount('reviews as reviews_count')
                    ->orderBy('reviews_count', 'desc');
                break;
            case 'newest':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $limit = $request->get('limit', 15);
        $businesses = $query->paginate($limit);

        $formatted = $this->formatBusinessList($businesses->items(), $user, $request->latitude, $request->longitude);

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Businesses fetched successfully',
            'data' => [
                'current_page' => $businesses->currentPage(),
                'data' => $formatted,
                'total' => $businesses->total(),
                'per_page' => $businesses->perPage(),
                'last_page' => $businesses->lastPage()
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response, JSON_PRESERVE_ZERO_FRACTION));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get business details with all new features.
     */
    public function getBusinessDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $id = $request->id;

        try {
            $business = NearbyBusiness::with([
                'category',
                'subcategory',
                'neighborhood',
                'galleryImages',
                'documents',
                'validOffers.images',
                'offers',
                'businessHours',
                'ratings',
                'reviews',
                'menuCategories.menuItems',
                'menuItems',
                'rates',
                'tariffs'
            ])->findOrFail($id);

            $user = Auth::user();
            $userRating = null;
            $userReview = null;
            $isBookmarked = false;

            if ($user) {
                $userRating = $business->ratings->where('user_id', $user->id)->first();
                $userReview = $business->reviews->where('user_id', $user->id)->first();
                $isBookmarked = DB::table('nearby_business_saves')
                    ->where('business_id', $id)
                    ->where('user_id', $user->id)
                    ->exists();
            }

            $ratingDistribution = [
                5 => $business->ratings->where('rating_value', 5)->count(),
                4 => $business->ratings->where('rating_value', 4)->count(),
                3 => $business->ratings->where('rating_value', 3)->count(),
                2 => $business->ratings->where('rating_value', 2)->count(),
                1 => $business->ratings->where('rating_value', 1)->count(),
            ];

            $details = [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'category' => $business->category ? [
                    'id' => $business->category->id,
                    'name' => $business->category->name
                ] : null,
                'subcategory' => $business->subcategory ? [
                    'id' => $business->subcategory->id,
                    'name' => $business->subcategory->name
                ] : null,
                'neighborhood' => $business->neighborhood ? [
                    'id' => $business->neighborhood->id,
                    'name' => $business->neighborhood->name
                ] : null,
                'description' => $business->description,
                'address' => $business->address,
                'latitude' => $business->latitude,
                'longitude' => $business->longitude,
                'phone' => $business->phone,
                'email' => $business->email,
                'website' => $business->website,
                'timing' => $business->timing,
                'featured_image' => $business->featured_image_url,
                'gallery_images' => $business->gallery_images_urls,
                'average_rating' => round($business->average_rating, 1),
                'reviews_count' => $business->reviews_count,
                'rating_distribution' => $ratingDistribution,
                'documents_completion' => 0,
                'is_open_now' => false,
                'today_hours' => null,
                'business_hours' => $business->businessHours->map(function ($hour) {
                    return [
                        'id' => $hour->id,
                        'day' => $hour->day_name ?? '',
                        'is_closed' => $hour->is_closed,
                        'is_24_hours' => $hour->is_24_hours,
                        'open_time' => $hour->open_time,
                        'close_time' => $hour->close_time,
                    ];
                }),
                'offers' => $business->validOffers->map(function ($offer) {
                    return [
                        'id' => $offer->id,
                        'title' => $offer->title,
                        'description' => $offer->description,
                        'discount_type' => $offer->discount_type,
                        'discount_value' => $offer->discount_value,
                        'discount_display' => $offer->discount_display,
                        'valid_from' => $offer->valid_from?->format('Y-m-d'),
                        'valid_to' => $offer->valid_to?->format('Y-m-d'),
                        'images' => $offer->images->map(function ($img) {
                            return [
                                'id' => $img->id,
                                'url' => asset('storage/' . $img->image_path)
                            ];
                        })
                    ];
                }),
                'menu' => $this->groupDocumentsByType($business->documents, 'menu'),
                'rates' => $this->groupDocumentsByType($business->documents, 'rates'),
                'tariff' => $this->groupDocumentsByType($business->documents, 'tariff'),
                'others' => $this->groupDocumentsByType($business->documents, 'others'),
                'user_rating' => $userRating ? $userRating->rating_value : null,
                'user_review' => $userReview ? $userReview->review : null,
                'is_bookmarked' => $isBookmarked,
                'recent_reviews' => $business->reviews->take(10)->map(function ($review) {
                    return [
                        'id' => $review->id,
                        'user' => [
                            'id' => $review->user?->id,
                            'name' => $review->user?->name,
                            'avatar' => $review->user?->userpic ? asset('storage/' . $review->user->userpic) : null
                        ],
                        'review' => $review->review,
                        'rating' => $review->rating?->rating_value,
                        'created_at' => $review->created_at->diffForHumans()
                    ];
                })
            ];

            $response = [
                'status' => true,
                'code' => 200,
                'message' => 'Business details fetched successfully',
                'data' => $details
            ];

            $encrypted = Crypt::encrypt(json_encode($response));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);
        } catch (\Exception $e) {
            \Log::error('API getBusinessDetails error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Error fetching business details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get business menu.
     */
    public function getBusinessMenu(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $business = NearbyBusiness::findOrFail($request->id);

        $menuCategories = $business->menuCategories()
            ->with([
                'menuItems' => function ($q) {
                    $q->active()->ordered();
                }
            ])
            ->active()
            ->ordered()
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'icon' => $category->icon_url,
                    'items' => $category->menuItems->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'name' => $item->name,
                            'description' => $item->description,
                            'price' => $item->price,
                            'discount_price' => $item->discount_price,
                            'final_price' => $item->final_price,
                            'formatted_price' => $item->formatted_price,
                            'formatted_final_price' => $item->formatted_final_price,
                            'currency' => $item->currency,
                            'discount_percentage' => $item->discount_percentage,
                            'has_discount' => $item->has_discount,
                            'is_vegetarian' => $item->is_vegetarian,
                            'is_spicy' => $item->is_spicy,
                            'is_popular' => $item->is_popular,
                            'preparation_time' => $item->preparation_time,
                            'calories' => $item->calories,
                            'serving_size' => $item->serving_size,
                            'image' => $item->menu_image_url,
                        ];
                    }),
                ];
            });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Menu fetched successfully',
            'data' => $menuCategories
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get business offers.
     */
    public function getBusinessOffers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $business = NearbyBusiness::findOrFail($request->id);

        $offers = $business->offers()
            ->with('images')
            ->when($request->valid_only, function ($q) {
                $q->valid();
            })
            ->when($request->offer_type, function ($q, $type) {
                $q->where('offer_type', $type);
            })
            ->orderBy('priority', 'desc')
            ->orderBy('featured', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('limit', 15));

        $formatted = $offers->map(function ($offer) {
            return [
                'id' => $offer->id,
                'title' => $offer->title,
                'description' => $offer->description,
                'offer_type' => $offer->offer_type,
                'offer_code' => $offer->offer_code,
                'discount_type' => $offer->discount_type,
                'discount_display' => $offer->discount_display,
                'discount_value' => $offer->discount_value,
                'valid_from' => $offer->valid_from?->format('d M Y'),
                'valid_to' => $offer->valid_to?->format('d M Y'),
                'min_order_value' => $offer->min_order_value,
                'max_discount_amount' => $offer->max_discount_amount,
                'terms_conditions' => $offer->terms_conditions,
                'redemption_instructions' => $offer->redemption_instructions,
                'image' => $offer->image_url,
                'all_images' => $offer->getAllImagesUrlsAttribute(),
                'is_featured' => $offer->featured,
                'priority' => $offer->priority,
                'is_valid' => $offer->is_valid,
                'is_expired' => $offer->is_expired,
                'is_upcoming' => $offer->is_upcoming,
                'usage_left' => $offer->usage_limit ? $offer->usage_limit - $offer->used_count : null,
            ];
        });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Offers fetched successfully',
            'data' => [
                'current_page' => $offers->currentPage(),
                'data' => $formatted,
                'total' => $offers->total(),
                'per_page' => $offers->perPage(),
                'last_page' => $offers->lastPage()
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get business hours.
     */
    public function getBusinessHours(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $business = NearbyBusiness::findOrFail($request->id);

        $hours = $business->businessHours()
            ->ordered()
            ->get()
            ->map(function ($hour) {
                return [
                    'id' => $hour->id,
                    'day' => $hour->day_name,
                    'short_day' => $hour->short_day_name,
                    'day_of_week' => $hour->day_of_week,
                    'is_closed' => $hour->is_closed,
                    'is_24_hours' => $hour->is_24_hours,
                    'open_time' => $hour->open_time?->format('g:i A'),
                    'close_time' => $hour->close_time?->format('g:i A'),
                    'break_start' => $hour->break_start?->format('g:i A'),
                    'break_end' => $hour->break_end?->format('g:i A'),
                    'hours_display' => $hour->hours_display,
                    'break_display' => $hour->break_display,
                    'is_today' => $hour->is_today,
                    'is_open_now' => $hour->is_open_now,
                    'time_slots' => $hour->time_slots,
                ];
            });

        $specialHours = $business->specialHours()
            ->where('date', '>=', now()->startOfDay())
            ->orderBy('date')
            ->get()
            ->map(function ($hour) {
                return [
                    'id' => $hour->id,
                    'date' => $hour->date->format('Y-m-d'),
                    'formatted_date' => $hour->formatted_date,
                    'is_closed' => $hour->is_closed,
                    'open_time' => $hour->open_time?->format('g:i A'),
                    'close_time' => $hour->close_time?->format('g:i A'),
                    'hours_display' => $hour->hours_display,
                    'reason' => $hour->reason,
                ];
            });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Business hours fetched successfully',
            'data' => [
                'regular_hours' => $hours,
                'special_hours' => $specialHours,
                'is_open_now' => $business->is_open_now,
                'today_hours' => $business->today_hours ? [
                    'day' => $business->today_hours->day_name,
                    'is_closed' => $business->today_hours->is_closed,
                    'is_24_hours' => $business->today_hours->is_24_hours,
                    'open_time' => $business->today_hours->open_time?->format('g:i A'),
                    'close_time' => $business->today_hours->close_time?->format('g:i A'),
                    'hours_display' => $business->today_hours->hours_display,
                ] : null,
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get business rates.
     */
    public function getBusinessRates(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $business = NearbyBusiness::findOrFail($request->id);

        $rates = $business->activeRates()
            ->ordered()
            ->get()
            ->map(function ($rate) {
                return [
                    'id' => $rate->id,
                    'name' => $rate->name,
                    'description' => $rate->description,
                    'rate_type' => $rate->rate_type,
                    'rate_type_label' => $rate->rate_type_label,
                    'amount' => $rate->amount,
                    'formatted_amount' => $rate->formatted_amount,
                    'total_amount' => $rate->total_amount,
                    'formatted_total' => $rate->formatted_total,
                    'currency' => $rate->currency,
                    'duration_text' => $rate->duration_text,
                    'is_negotiable' => $rate->is_negotiable,
                    'tax_percentage' => $rate->tax_percentage,
                    'service_fee' => $rate->service_fee,
                    'tax_amount' => $rate->tax_amount,
                    'subtotal' => $rate->subtotal,
                    'additional_terms' => $rate->additional_terms,
                ];
            });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Rates fetched successfully',
            'data' => $rates
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Submit a new business with enhanced features.
     */
    public function submitBusiness(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:nearby_businesses,name',
            'category_id' => 'required|exists:nearby_business_categories,id',
            'subcategory_id' => 'nullable|exists:nearby_business_subcategories,id',
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'timing' => 'nullable|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',

            // Documents validation with new document types
            'documents' => 'required|array|min:1',
            'documents.*.type' => 'required|exists:nearby_document_types,slug',
            'documents.*.number' => 'nullable|string|max:255',
            'documents.*.expiry_date' => 'nullable|date',
            'documents.*.file' => 'required|file|mimes:jpeg,png,jpg,pdf|max:10240',

            // Business Hours validation (optional for submission)
            'business_hours' => 'nullable|array',
            'business_hours.*.day_of_week' => 'required_with:business_hours|integer|between:0,6',
            'business_hours.*.is_closed' => 'boolean',
            'business_hours.*.open_time' => 'nullable|required_without:business_hours.*.is_closed|date_format:H:i',
            'business_hours.*.close_time' => 'nullable|required_with:business_hours.*.open_time|date_format:H:i|after:business_hours.*.open_time',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        DB::beginTransaction();

        try {
            // Determine neighborhood from user's location
            $neighborhoodId = $user->neighborhood_id;

            if (!$neighborhoodId && $request->filled('latitude') && $request->filled('longitude')) {
                // Find nearest neighborhood
                $neighborhood = $this->findNearestNeighborhood(
                    $request->latitude,
                    $request->longitude
                );
                $neighborhoodId = $neighborhood?->id;
            }

            $data = $request->except(['featured_image', 'gallery_images', 'documents', 'business_hours']);
            $data['user_id'] = $user->id;
            $data['neighborhood_id'] = $neighborhoodId;
            $data['slug'] = Str::slug($request->name);
            $data['created_by_type'] = 'user';
            $data['status'] = 0; // Pending approval
            $data['rejected'] = 0;

            // Handle featured image
            if ($request->hasFile('featured_image')) {
                $data['featured_image'] = $request->file('featured_image')
                    ->store('nearby/businesses/featured', 'public');
            }

            $business = NearbyBusiness::create($data);

            // Handle gallery images
            if ($request->hasFile('gallery_images')) {
                foreach ($request->file('gallery_images') as $index => $image) {
                    $path = $image->store('nearby/businesses/gallery', 'public');

                    NearbyBusinessGalleryImage::create([
                        'business_id' => $business->id,
                        'image_path' => $path,
                        'sort_order' => $index
                    ]);
                }
            }

            // Save documents with enhanced fields
            foreach ($request->documents as $docData) {
                $file = $docData['file'];
                $path = $file->store('nearby/businesses/documents', 'public');

                $documentType = NearbyDocumentType::where('slug', $docData['type'])->first();

                NearbyBusinessDocument::create([
                    'business_id' => $business->id,
                    'document_name' => $file->getClientOriginalName(),
                    'document_type' => $docData['type'],
                    'document_number' => $docData['number'] ?? null,
                    'expiry_date' => $docData['expiry_date'] ?? null,
                    'document_file' => $path,
                    'is_mandatory' => $documentType->is_mandatory ?? false,
                    'document_size' => $file->getSize(),
                    'document_mime_type' => $file->getMimeType(),
                    'uploaded_by_type' => 'user',
                    'uploaded_by_id' => $user->id,
                    'verified' => false
                ]);
            }

            // Save business hours if provided
            if ($request->has('business_hours')) {
                foreach ($request->business_hours as $hours) {
                    NearbyBusinessHour::create([
                        'business_id' => $business->id,
                        'day_of_week' => $hours['day_of_week'],
                        'is_closed' => $hours['is_closed'] ?? false,
                        'open_time' => $hours['open_time'] ?? null,
                        'close_time' => $hours['close_time'] ?? null,
                    ]);
                }
            }

            DB::commit();

            // Send notification to admins
            $this->notifyAdminsAboutNewBusiness($business);

            $response = [
                'status' => true,
                'code' => 200,
                'message' => 'Business submitted successfully. It will be reviewed by our team.',
                'data' => [
                    'business_id' => $business->id
                ]
            ];

            $encrypted = Crypt::encrypt(json_encode($response));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Business submission failed: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Failed to submit business. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit rating and review in one API with image upload support.
     */
    public function submitRatingAndReview(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id',
            'rating' => 'required|numeric|min:1|max:5',
            'review' => 'nullable|string|max:1000',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:5120'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $id = $request->id;
        $business = NearbyBusiness::findOrFail($id);

        DB::beginTransaction();

        try {
            // Create or update rating
            $rating = NearbyBusinessRating::updateOrCreate(
                [
                    'business_id' => $id,
                    'user_id' => $user->id
                ],
                [
                    'rating_value' => $request->rating
                ]
            );

            // Create or update review if provided
            $review = null;
            if ($request->filled('review')) {
                $review = NearbyBusinessReview::updateOrCreate(
                    [
                        'business_id' => $id,
                        'user_id' => $user->id
                    ],
                    [
                        'review' => $request->review,
                        'rating_id' => $rating->id
                    ]
                );

                // Handle image uploads
                if ($request->hasFile('images')) {
                    // Delete old images
                    foreach ($review->images as $oldImage) {
                        \Storage::disk('public')->delete($oldImage->image_path);
                        $oldImage->delete();
                    }

                    // Upload new images
                    foreach ($request->file('images') as $index => $image) {
                        $path = $image->store('nearby/reviews', 'public');

                        DB::table('nearby_business_review_images')->insert([
                            'review_id' => $review->id,
                            'image_path' => $path,
                            'sort_order' => $index,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    }
                }
            }

            DB::commit();

            $response = [
                'status' => true,
                'code' => 200,
                'message' => 'Rating and review submitted successfully',
                'data' => [
                    'rating_id' => $rating->id,
                    'review_id' => $review?->id,
                    'average_rating' => round($business->fresh()->average_rating, 1)
                ]
            ];

            $encrypted = Crypt::encrypt(json_encode($response));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Submit rating/review failed: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Failed to submit rating/review',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all reviews with images and likes.
     */
    public function getReviewsWithDetails(Request $request, $id = null)
    {
        if ($id === null) {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:nearby_businesses,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'message' => 'Validation failed',
                    'error' => $validator->errors()->first()
                ], 400);
            }
            $id = $request->id;
        }

        $business = NearbyBusiness::with(['category', 'subcategory', 'neighborhood', 'ratings'])->findOrFail($id);
        $user = Auth::user();

        $ratingDistribution = [
            5 => $business->ratings->where('rating_value', 5)->count(),
            4 => $business->ratings->where('rating_value', 4)->count(),
            3 => $business->ratings->where('rating_value', 3)->count(),
            2 => $business->ratings->where('rating_value', 2)->count(),
            1 => $business->ratings->where('rating_value', 1)->count(),
        ];

        $reviews = NearbyBusinessReview::with([
            'user:id,name,userpic,neighborhood_id',
            'user.neighborhood:id,name',
            'rating:id,business_id,user_id,rating_value',
            'images',
            'businessReply'
        ])
            ->where('business_id', $id)
            ->withCount('likes')
            ->latest()
            ->paginate($request->get('limit', 15));

        $formatted = $reviews->map(function ($review) use ($user) {
            $userLiked = false;
            if ($user) {
                $userLiked = DB::table('nearby_business_review_likes')
                    ->where('review_id', $review->id)
                    ->where('user_id', $user->id)
                    ->exists();
            }

            // Get rating value - check both relationship and direct query
            $ratingValue = 0;
            if ($review->rating) {
                $ratingValue = $review->rating->rating_value;
            } else {
                // Fallback: query rating directly
                $rating = NearbyBusinessRating::where('business_id', $review->business_id)
                    ->where('user_id', $review->user_id)
                    ->first();
                $ratingValue = $rating ? $rating->rating_value : 0;
            }

            return [
                'id' => $review->id,
                'user' => [
                    'id' => $review->user?->id,
                    'name' => $review->user?->name,
                    'avatar' => $review->user?->userpic ? asset('storage/' . $review->user->userpic) : null,
                    'neighborhood' => $review->user?->neighborhood?->name
                ],
                'rating' => $ratingValue,
                'review' => $review->review,
                'images' => $review->images->map(function ($img) {
                    return [
                        'id' => $img->id,
                        'url' => asset('storage/' . $img->image_path),
                        'sort_order' => $img->sort_order
                    ];
                }),
                'likes_count' => $review->likes_count,
                'user_liked' => $userLiked,
                'business_reply' => $review->businessReply ? [
                    'reply' => $review->businessReply->reply,
                    'replied_at' => $review->businessReply->created_at->diffForHumans()
                ] : null,
                'created_at' => $review->created_at->diffForHumans()
            ];
        });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Reviews fetched successfully',
            'data' => [
                'business' => [
                    'id' => $business->id,
                    'name' => $business->name,
                    'slug' => $business->slug,
                    'featured_image' => $business->featured_image_url,
                    'address' => $business->address,
                    'phone' => $business->phone,
                    'average_rating' => round($business->average_rating, 1),
                    'reviews_count' => $business->reviews_count,
                    'rating_distribution' => $ratingDistribution,
                    'category' => $business->category ? [
                        'id' => $business->category->id,
                        'name' => $business->category->name
                    ] : null,
                    'subcategory' => $business->subcategory ? [
                        'id' => $business->subcategory->id,
                        'name' => $business->subcategory->name
                    ] : null,
                    'neighborhood' => $business->neighborhood ? [
                        'id' => $business->neighborhood->id,
                        'name' => $business->neighborhood->name
                    ] : null
                ],
                'current_page' => $reviews->currentPage(),
                'reviews' => $formatted,
                'total' => $reviews->total(),
                'per_page' => $reviews->perPage(),
                'last_page' => $reviews->lastPage()
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Like/Unlike a review.
     */
    public function toggleReviewLike(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'review_id' => 'required|exists:nearby_business_reviews,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $reviewId = $request->review_id;
        $review = NearbyBusinessReview::findOrFail($reviewId);

        $existingLike = DB::table('nearby_business_review_likes')
            ->where('review_id', $reviewId)
            ->where('user_id', $user->id)
            ->first();

        if ($existingLike) {
            DB::table('nearby_business_review_likes')
                ->where('review_id', $reviewId)
                ->where('user_id', $user->id)
                ->delete();
            $liked = false;
            $message = 'Review unliked';
        } else {
            DB::table('nearby_business_review_likes')->insert([
                'review_id' => $reviewId,
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $liked = true;
            $message = 'Review liked';
        }

        $likesCount = DB::table('nearby_business_review_likes')
            ->where('review_id', $reviewId)
            ->count();

        $response = [
            'status' => true,
            'code' => 200,
            'message' => $message,
            'data' => [
                'liked' => $liked,
                'likes_count' => $likesCount
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Business owner reply to review.
     */
    public function replyToReview(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'review_id' => 'required|exists:nearby_business_reviews,id',
            'reply' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $reviewId = $request->review_id;
        $review = NearbyBusinessReview::findOrFail($reviewId);
        $business = $review->business;

        // Check if user is the business owner
        if ($business->user_id !== $user->id) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'message' => 'Only business owner can reply to reviews'
            ], 403);
        }

        $reply = DB::table('nearby_business_review_replies')->updateOrInsert(
            ['review_id' => $reviewId],
            [
                'reply' => $request->reply,
                'replied_by' => $user->id,
                'updated_at' => now(),
                'created_at' => now()
            ]
        );

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Reply submitted successfully',
            'data' => [
                'review_id' => $reviewId,
                'reply' => $request->reply
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get document types for business submission.
     */
    public function getDocumentTypes(Request $request)
    {
        $documentTypes = NearbyDocumentType::where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function ($type) {
                return [
                    'id' => $type->id,
                    'name' => $type->name,
                    'slug' => $type->slug,
                    'description' => $type->description,
                    'is_mandatory' => $type->is_mandatory,
                    'max_files' => $type->max_files,
                    'allowed_file_types' => $type->allowed_file_types_array,
                    'max_file_size' => $type->max_file_size,
                    'max_file_size_display' => $type->max_file_size_in_mb,
                ];
            });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Document types fetched successfully',
            'data' => $documentTypes
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Save/Bookmark a business.
     */
    public function saveBusiness(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        try {
            $businessId = $request->id;
            $exists = DB::table('nearby_business_saves')
                ->where('business_id', $businessId)
                ->where('user_id', $user->id)
                ->exists();

            if ($exists) {
                $response = [
                    'status' => false,
                    'code' => 400,
                    'message' => 'Business already saved'
                ];
            } else {
                DB::table('nearby_business_saves')->insert([
                    'business_id' => $businessId,
                    'user_id' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                $response = [
                    'status' => true,
                    'code' => 200,
                    'message' => 'Business saved successfully'
                ];
            }

            $encrypted = Crypt::encrypt(json_encode($response));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);
        } catch (\Exception $e) {
            \Log::error('Save business error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Failed to save business',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Unsave/Remove bookmark from a business.
     */
    public function unsaveBusiness(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:nearby_businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        try {
            $businessId = $request->id;
            $deleted = DB::table('nearby_business_saves')
                ->where('business_id', $businessId)
                ->where('user_id', $user->id)
                ->delete();

            if ($deleted) {
                $response = [
                    'status' => true,
                    'code' => 200,
                    'message' => 'Business unsaved successfully'
                ];
            } else {
                $response = [
                    'status' => false,
                    'code' => 404,
                    'message' => 'Business was not saved'
                ];
            }

            $encrypted = Crypt::encrypt(json_encode($response));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);
        } catch (\Exception $e) {
            \Log::error('Unsave business error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Failed to unsave business',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's bookmarked/saved businesses.
     */
    public function getBookmarkedBusinesses(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:50',
            'sort_by' => 'nullable|in:recent,rating,name,distance',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'radius' => 'nullable|numeric|min:1|max:50',
            'search' => 'nullable|string|min:1|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        try {
            // Get user's latitude and longitude (optional from request or user profile)
            $latitude = $request->filled('latitude') ? $request->latitude : $user->latitude;
            $longitude = $request->filled('longitude') ? $request->longitude : $user->longitude;

            $query = NearbyBusiness::with([
                'category',
                'subcategory',
                'neighborhood',
                'activeOffers' => function ($q) {
                    $q->latest()->limit(3);
                },
                'businessHours'
            ])
            ->whereIn('id', function($q) use ($user) {
                $q->select('business_id')
                    ->from('nearby_business_saves')
                    ->where('user_id', $user->id);
            })
            ->where('status', 1)
            ->where('active_status', 1);

            // Apply search filter if provided
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%")
                      ->orWhere('slug', 'like', "%{$searchTerm}%")
                      ->orWhere('description', 'like', "%{$searchTerm}%")
                      ->orWhere('address', 'like', "%{$searchTerm}%");
                });
            }

            // If latitude and longitude provided, use distance-based search
            if ($latitude && $longitude && $request->get('sort_by') == 'distance') {
                $radius = $request->get('radius', 50); // Default 50km for bookmarks
                $businesses = $this->getNearbyBusinesses(
                    $latitude,
                    $longitude,
                    $radius,
                    $query
                );

                // Sort by distance
                $businesses = $businesses->sortBy('distance');

                $formatted = $this->formatBusinessList($businesses, $user, $latitude, $longitude);

                $response = [
                    'status' => true,
                    'code' => 200,
                    'message' => 'Bookmarked businesses fetched successfully',
                    'data' => $formatted
                ];

                $encrypted = Crypt::encrypt(json_encode($response, JSON_PRESERVE_ZERO_FRACTION));

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Success',
                    'data' => $encrypted
                ]);
            }

            // Apply sorting
            switch ($request->get('sort_by', 'recent')) {
                case 'rating':
                    $query->withAvg('ratings as avg_rating', 'rating_value')
                        ->orderBy('avg_rating', 'desc');
                    break;
                case 'name':
                    $query->orderBy('name');
                    break;
                case 'recent':
                default:
                    $query->orderBy('created_at', 'desc');
                    break;
            }

            $limit = $request->get('limit', 15);
            $businesses = $query->paginate($limit);

            $formatted = $this->formatBusinessList($businesses->items(), $user, $latitude, $longitude);

            $response = [
                'status' => true,
                'code' => 200,
                'message' => 'Bookmarked businesses fetched successfully',
                'data' => [
                    'current_page' => $businesses->currentPage(),
                    'data' => $formatted,
                    'total' => $businesses->total(),
                    'per_page' => $businesses->perPage(),
                    'last_page' => $businesses->lastPage()
                ]
            ];

            $encrypted = Crypt::encrypt(json_encode($response, JSON_PRESERVE_ZERO_FRACTION));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);
        } catch (\Exception $e) {
            \Log::error('Get bookmarked businesses error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Failed to fetch bookmarked businesses',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper: Format business list for API response with new fields.
     */
    private function formatBusinessList($businesses, $user = null, $userLat = null, $userLng = null)
    {
        // Get all bookmarked business IDs for the user in one query
        $bookmarkedIds = [];
        if ($user) {
            $bookmarkedIds = DB::table('nearby_business_saves')
                ->where('user_id', $user->id)
                ->pluck('business_id')
                ->toArray();
        }

        return collect($businesses)->map(function ($business) use ($user, $userLat, $userLng, $bookmarkedIds) {
            $userRating = null;
            if ($user) {
                $userRating = $business->ratings()
                    ->where('user_id', $user->id)
                    ->first();
            }

            $hasOffers = $business->activeOffers()->count() > 0;
            $topOffer = $hasOffers ? $business->activeOffers()->first() : null;

            $distance = null;
            if (isset($business->distance)) {
                $distance = $business->distance;
            } elseif ($userLat && $userLng && $business->latitude && $business->longitude) {
                $distance = $this->calculateDistance($userLat, $userLng, $business->latitude, $business->longitude);
            }

            return [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'category' => $business->category?->name,
                'subcategory' => $business->subcategory?->name,
                'neighborhood' => $business->neighborhood?->name,
                'description' => $business->description,
                'address' => $business->address,
                'latitude' => $business->latitude,
                'longitude' => $business->longitude,
                'phone' => $business->phone,
                'featured_image' => $business->featured_image_url,
                'average_rating' => round($business->average_rating, 1),
                'reviews_count' => $business->reviews_count,
                'offers_count' => $business->validOffers()->count(),
                'has_offers' => $hasOffers,
                'top_offer' => $topOffer ? [
                    'title' => $topOffer->title,
                    'discount_display' => $topOffer->discount_display,
                    'image' => $topOffer->image_url,
                ] : null,
                'user_rating' => $userRating?->rating_value,
                'is_bookmarked' => in_array($business->id, $bookmarkedIds),
                'timing' => $business->timing,
                'is_open_now' => $business->is_open_now,
                'distance' => $distance ? number_format(round($distance, 2), 2, '.', '') : null,
                'distance_text' => $distance ? round($distance, 1) . ' km away' : null,
                'documents_completion' => $business->documents_completion,
            ];
        });
    }

    /**
     * Helper: Get nearby businesses by coordinates.
     */
    private function getNearbyBusinesses($lat, $lng, $radius = 10, $query = null)
    {
        $haversine = "(6371 * acos(cos(radians($lat))
                     * cos(radians(latitude))
                     * cos(radians(longitude) - radians($lng))
                     + sin(radians($lat))
                     * sin(radians(latitude))))";

        $businessQuery = $query ?? NearbyBusiness::where('status', 1)->where('active_status', 1);

        return $businessQuery
            ->select('nearby_businesses.*')
            ->selectRaw("{$haversine} AS distance")
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->having('distance', '<=', $radius)
            ->orderBy('distance')
            ->get();
    }

    /**
     * Helper: Find nearest neighborhood by coordinates.
     */
    private function findNearestNeighborhood($lat, $lng)
    {
        $haversine = "(6371 * acos(cos(radians($lat))
                     * cos(radians(latitude))
                     * cos(radians(longitude) - radians($lng))
                     + sin(radians($lat))
                     * sin(radians(latitude))))";

        return Neighborhood::select('*')
            ->selectRaw("{$haversine} AS distance")
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('status', 1)
            ->having('distance', '<=', 20) // Within 20km
            ->orderBy('distance')
            ->first();
    }

    /**
     * Helper: Notify admins about new business submission.
     */
    private function notifyAdminsAboutNewBusiness($business)
    {
        $admins = Admin::where('role_id', 1)->get();

        if ($admins->isEmpty()) {
            return;
        }

        $title = 'New Business Pending Approval - Nearby Module';
        $body = "Business: {$business->name} from {$business->user?->name} needs review. Documents submitted: " . $business->documents()->count();

        $mailSubject = 'New Business Pending Approval - Nearby Module';
        $mailMessage = "
            <html>
                <head><title>New Business Submission</title></head>
                <body>
                    <p>Hello Admin,</p>
                    <p>A new business has been submitted for approval in the Nearby module:</p>
                    <ul>
                        <li><strong>Business:</strong> {$business->name}</li>
                        <li><strong>Owner:</strong> {$business->user?->name}</li>
                        <li><strong>Category:</strong> {$business->category?->name}</li>
                        <li><strong>Subcategory:</strong> {$business->subcategory?->name}</li>
                        <li><strong>Neighborhood:</strong> {$business->neighborhood?->name}</li>
                        <li><strong>Documents Submitted:</strong> {$business->documents()->count()}</li>
                        <li><strong>Submitted:</strong> {$business->created_at->format('d M Y, h:i A')}</li>
                    </ul>
                    <p>Please review the business documents and approve/reject accordingly.</p>
                    <p>– NeighboursNook System</p>
                </body>
            </html>
        ";

        $mailService = new MailService();

        foreach ($admins as $admin) {
            // Create notification in database
            Notification::create([
                'transaction_id' => $business->id,
                'transaction_type' => 'new_business_pending',
                'user_id' => $admin->id,
                'neighborhood_id' => $business->neighborhood_id,
                'title' => $title,
                'message' => $body,
                'status' => 1
            ]);

            // Send email
            try {
                $mailService->mail($admin->email, $mailSubject, $mailMessage);
            } catch (\Exception $e) {
                \Log::error('Admin notification failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Helper: Group documents by type with URLs as array.
     */
    private function groupDocumentsByType($documents, $type)
    {
        $filtered = $documents->filter(function($doc) use ($type) {
            return strtolower($doc->document_type) === $type && !empty($doc->document_file);
        });

        if ($filtered->isEmpty()) {
            return [];
        }

        // Group by document name
        $grouped = $filtered->groupBy('document_name');
        
        return $grouped->map(function($docs, $name) use ($type) {
            $totalSize = $docs->sum('document_size');
            $first = $docs->first();
            
            return [
                'name' => $name,
                'type' => $type,
                'url' => $docs->pluck('document_url')->values()->toArray(),
                'size' => $this->formatBytes($totalSize),
                'created_at' => $first->created_at->format('Y-m-d H:i:s')
            ];
        })->values()->toArray();
    }

    /**
     * Helper: Format bytes to human readable size.
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
