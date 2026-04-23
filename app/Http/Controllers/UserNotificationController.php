<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Services\NotificationService;
use App\Models\User;
use App\Models\Neighborhood;
use App\Models\DefaultNearbyNeighborhood;
use App\Models\NearbyNeighborhood;
use App\Models\City;
use App\Models\Post;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Business;
use App\Models\MarketplaceProduct;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Carbon\Carbon;
use Illuminate\Support\Str;
use App\Jobs\SendBulkNotificationJob;

class UserNotificationController extends Controller
{
    /**
     * Helper method to encrypt response data
     */
    private function encryptResponse($data)
    {
        return [
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => Crypt::encrypt(json_encode($data))
        ];
    }
    
    /**
     * Helper method to encrypt error response
     */
    private function encryptError($message, $code = 400, $errors = [])
    {
        $response = [
            'status' => false,
            'code' => $code,
            'message' => $message
        ];
        
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }
        
        return [
            'status' => false,
            'code' => $code,
            'message' => 'Error',
            'data' => Crypt::encrypt(json_encode($response))
        ];
    }

    /**
     * Get user notifications
     * GET /api/notifications
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();

            // Only unread notifications
            $query = UserNotification::where('user_id', $user->id)
                ->unread()
                ->orderBy('created_at', 'desc');

            // Optional: filter by module if provided
            if ($request->has('module')) {
                $query->where('module', $request->module);
            }

            $notifications = $query->paginate($request->get('per_page', 20));

            $formattedNotifications = $notifications->getCollection()->map(function ($notification) {
                $data = is_string($notification->data)
                    ? json_decode($notification->data, true)
                    : (array) $notification->data;

                // Initialize image_url as empty array
                $imageUrl = [];
                
                // First, check for images array
                if (isset($data['images']) && is_array($data['images'])) {
                    $images = $data['images'];
                    // Convert all images to strings and add to array
                    foreach ($images as $image) {
                        if (is_array($image) && isset($image['url'])) {
                            $imageUrl[] = (string) $image['url'];
                        } elseif (!empty($image)) {
                            $imageUrl[] = (string) $image;
                        }
                    }
                } 
                // If no images array but image_url exists
                elseif (isset($data['image_url'])) {
                    if (is_array($data['image_url'])) {
                        // Add all image URLs to the array
                        foreach ($data['image_url'] as $url) {
                            if (!empty($url)) {
                                $imageUrl[] = (string) $url;
                            }
                        }
                    } elseif (!empty($data['image_url'])) {
                        // Add single image URL to array
                        $imageUrl[] = (string) $data['image_url'];
                    }
                    // If $data['image_url'] is empty string or empty array, $imageUrl remains empty array
                }
                // Check if images might be stored as a JSON string
                elseif (isset($data['images']) && is_string($data['images'])) {
                    $decodedImages = json_decode($data['images'], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decodedImages)) {
                        foreach ($decodedImages as $image) {
                            if (is_array($image) && isset($image['url'])) {
                                $imageUrl[] = (string) $image['url'];
                            } elseif (!empty($image)) {
                                $imageUrl[] = (string) $image;
                            }
                        }
                    }
                }

                return [
                    'id' => $notification->id,
                    'user_id' => $notification->user_id,
                    'title' => $notification->title,
                    'body' => $notification->body,
                    'type' => $data['type'] ?? null,
                    'module' => $notification->module,
                    'action' => $data['action'] ?? null,
                    'image_url' => $imageUrl, // Always return array (empty or with URLs)
                    'payload' => $data['payload'] ?? null,
                    'neighborhood_id' => $notification->neighborhood_id,
                    'sent_at' => $notification->sent_at,
                    'read_at' => $notification->read_at,
                    'delivered' => (bool) $notification->delivered,
                    'clicked' => (bool) $notification->clicked,
                    'created_at' => $notification->created_at,
                    'updated_at' => $notification->updated_at,
                ];
            });

            $payload = [
                'success' => true,
                'message' => 'Notifications retrieved successfully.',
                'data' => $formattedNotifications,
                'pagination' => [
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage(),
                    'per_page' => $notifications->perPage(),
                    'total' => $notifications->total(),
                ]
            ];

            $encrypted = $this->encryptResponse($payload)['data'];

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ], 200);

        } catch (\Exception $e) {
            // Log the actual error for debugging
            \Log::error('Notification retrieval error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Failed to retrieve notifications: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'notification_id' => 'required|exists:user_notifications,id'
            ]);
            
            if ($validator->fails()) {
                return response()->json($this->encryptError(
                    'Validation error',
                    422,
                    $validator->errors()->toArray()
                ));
            }
            
            $user = Auth::user();
            $notification = UserNotification::where('id', $request->notification_id)
                ->where('user_id', $user->id)
                ->first();
            
            if (!$notification) {
                return response()->json($this->encryptError(
                    'Notification not found or access denied',
                    404
                ));
            }
            
            $notification->markAsRead();
            
            $responseData = [
                'success' => true,
                'message' => 'Notification marked as read',
                'data' => $notification
            ];
            
            return response()->json($this->encryptResponse($responseData));
            
        } catch (\Exception $e) {
            return response()->json($this->encryptError('Failed to mark notification as read', 500));
        }
    }
    
    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        try {
            $user = Auth::user();
            
            $updated = UserNotification::where('user_id', $user->id)
                ->whereNull('read_at')
                ->update([
                    'read_at' => now(),
                    'updated_at' => now()
                ]);
            
            $responseData = [
                'success' => true,
                'message' => "{$updated} notifications marked as read",
                'count' => $updated
            ];
            
            return response()->json($this->encryptResponse($responseData));
            
        } catch (\Exception $e) {
            return response()->json($this->encryptError('Failed to mark all notifications as read', 500));
        }
    }
    
    /**
     * Get unread notifications count
     */
    public function unreadCount()
    {
        try {
            $user = Auth::user();
            
            $count = UserNotification::where('user_id', $user->id)
                ->whereNull('read_at')
                ->count();
            
            $responseData = [
                'success' => true,
                'message' => 'Unread count retrieved successfully',
                'data' => [
                    'unread_count' => $count
                ]
            ];
            
            return response()->json($this->encryptResponse($responseData));
            
        } catch (\Exception $e) {
            return response()->json($this->encryptError('Failed to get unread count', 500));
        }
    }
    
    /**
     * Clear all notifications
     */
    public function clearAll()
    {
        try {
            $user = Auth::user();
            
            $deleted = UserNotification::where('user_id', $user->id)->delete();
            
            $responseData = [
                'success' => true,
                'message' => "{$deleted} notifications cleared",
                'count' => $deleted
            ];
            
            return response()->json($this->encryptResponse($responseData));
            
        } catch (\Exception $e) {
            return response()->json($this->encryptError('Failed to clear notifications', 500));
        }
    }
    
    /**
     * Delete specific notification
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            
            $notification = UserNotification::where('id', $id)
                ->where('user_id', $user->id)
                ->first();
            
            if (!$notification) {
                return response()->json($this->encryptError(
                    'Notification not found or access denied',
                    404
                ));
            }
            
            $notification->delete();
            
            $responseData = [
                'success' => true,
                'message' => 'Notification deleted successfully'
            ];
            
            return response()->json($this->encryptResponse($responseData));
            
        } catch (\Exception $e) {
            return response()->json($this->encryptError('Failed to delete notification', 500));
        }
    }
    
    /**
     * Get notification statistics
     */
    public function stats()
    {
        try {
            $user = Auth::user();
            
            $total = UserNotification::where('user_id', $user->id)->count();
            $unread = UserNotification::where('user_id', $user->id)
                ->whereNull('read_at')
                ->count();
            $read = $total - $unread;
            
            // Count by module
            $byModule = UserNotification::where('user_id', $user->id)
                ->selectRaw('module, count(*) as count')
                ->groupBy('module')
                ->get()
                ->pluck('count', 'module');
            
            $responseData = [
                'success' => true,
                'message' => 'Statistics retrieved successfully',
                'data' => [
                    'total' => $total,
                    'unread' => $unread,
                    'read' => $read,
                    'by_module' => $byModule,
                    'last_7_days' => $this->getLast7DaysStats($user->id)
                ]
            ];
            
            return response()->json($this->encryptResponse($responseData));
            
        } catch (\Exception $e) {
            return response()->json($this->encryptError('Failed to get statistics', 500));
        }
    }
    
    /**
     * Get last 7 days notification stats
     */
    private function getLast7DaysStats($userId)
    {
        $sevenDaysAgo = now()->subDays(7);
        
        return UserNotification::where('user_id', $userId)
            ->where('created_at', '>=', $sevenDaysAgo)
            ->selectRaw('DATE(created_at) as date, count(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }
    
    /**
	 * Display a listing of the resource (Admin view).
	 */
	public function indexadmin(Request $request)
	{
		try {
			$query = UserNotification::with(['user', 'neighborhood'])
				->orderBy('created_at', 'desc');
			
			// Filter by module if provided
			if ($request->has('module') && $request->module != '') {
				$query->where('module', $request->module);
			}
			
			// Filter by status if provided
			if ($request->has('status') && $request->status != '') {
				$query->where('status', $request->status);
			}
			
			// Filter by neighborhood if provided
			if ($request->has('neighborhood_id') && $request->neighborhood_id != '') {
				$query->where('neighborhood_id', $request->neighborhood_id);
			}
			
			$notifications = $query->paginate(20);
			
			// Get neighborhoods for filter dropdown
			$neighborhoods = Neighborhood::where('status', 1)
				->orderBy('name')
				->get();
				
			return view('admin.notifications.index', compact('notifications', 'neighborhoods'));
			
		} catch (\Exception $e) {
			Log::error('Error loading admin notifications: ' . $e->getMessage());
			Log::error('Stack trace: ' . $e->getTraceAsString());
			
			return back()->with('error', 'Error loading notifications: ' . $e->getMessage());
		}
	}

    /**
	 * Show the form for creating a new notification.
	 */
	public function create()
	{
		try {
			$neighborhoods = Neighborhood::where('status', 1)->get();
			$users = User::where('verified', 1)
				->where('status', 1)
				->select('id', 'name', 'email', 'neighborhood_id')
				->get();
			
			// Get all cities with their states
			$cities = City::with('state')
				->where('status', 1)
				->get();
			
			// Get all actions grouped by module
			$actionsByModule = UserNotification::getActionsByModule();
			
			// Get repeat options
			$repeatOptions = [
				'none' => 'Don\'t Repeat',
				'daily' => 'Daily',
				'weekly' => 'Weekly',
				'monthly' => 'Monthly',
				'custom' => 'Custom Interval',
			];
			
			// Get days of week for checkboxes
			$daysOfWeek = [
				'monday' => 'Monday',
				'tuesday' => 'Tuesday',
				'wednesday' => 'Wednesday',
				'thursday' => 'Thursday',
				'friday' => 'Friday',
				'saturday' => 'Saturday',
				'sunday' => 'Sunday',
			];
				
			return view('admin.notifications.create', compact(
				'neighborhoods', 
				'users',
				'cities',
				'actionsByModule',
				'repeatOptions',
				'daysOfWeek'
			));
		} catch (\Exception $e) {
			Log::error('Error loading notification create form: ' . $e->getMessage());
			Log::error('Stack trace: ' . $e->getTraceAsString());
			return back()->with('error', 'Error loading form: ' . $e->getMessage());
		}
	}

    /**
 * Send notification to users based on selection criteria with nearby neighborhood support
 */
public function send(Request $request)
{
    $request->validate([
        'target_type' => 'required|in:all_users,specific_users,by_neighborhood,by_city',
        'user_ids' => 'nullable|array',
        'user_ids.*' => 'exists:users,id',
        'neighborhood_ids' => 'nullable|array',
        'neighborhood_ids.*' => 'exists:neighborhoods,id',
        'city_ids' => 'nullable|array',
        'city_ids.*' => 'exists:cities,id',
        'title' => 'required|string|max:255',
        'body' => 'required|string',
        'notification_action' => 'required|string',
        'module' => 'nullable|string',
        'send_push' => 'boolean',
        'images' => 'nullable|array',
        'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        // NEW VALIDATION RULES FOR SCHEDULING
        'send_type' => 'required|in:immediate,scheduled',
        'scheduled_at' => 'nullable|required_if:send_type,scheduled|date|after_or_equal:now',
        'repeat_type' => 'required|in:none,daily,weekly,monthly,custom',
        'repeat_interval' => 'nullable|integer|min:1|max:365|required_if:repeat_type,custom',
        'repeat_days' => 'nullable|array',
        'repeat_days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
        'repeat_count' => 'nullable|integer|min:1|max:1000',
        'repeat_until' => 'nullable|date|after_or_equal:scheduled_at',
        'send_push_immediate' => 'boolean',
        // NEW FIELD FOR NEARBY NEIGHBORHOODS
        'include_nearby_neighborhoods' => 'nullable|boolean',
    ]);

    try {
        // Start database transaction
        \DB::beginTransaction();
        
        // Log the start of notification sending
        Log::info('Notification send process started', [
            'target_type' => $request->target_type,
            'action' => $request->notification_action,
            'send_type' => $request->send_type,
            'repeat_type' => $request->repeat_type,
            'include_nearby' => $request->input('include_nearby_neighborhoods', false),
            'timestamp' => now(),
            'ip' => $request->ip()
        ]);

        // Handle image uploads
        $imageUrls = [];
        
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $filename = 'notification_' . time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $path = $image->storeAs('notifications/images', $filename, 'public');
                $imageUrls[] = asset('storage/' . $path);
            }
        }

        // Determine module and type based on action
        $notificationAction = $request->notification_action;
        $module = $request->module;
        $type = $this->getTypeFromAction($notificationAction);
        
        if (empty($module)) {
            $module = $this->getModuleFromAction($notificationAction);
        }

        // Handle send type and scheduling
        $sendType = $request->input('send_type', 'immediate');
        $scheduledAt = null;
        $status = UserNotification::STATUS_PENDING;
        $sendPushImmediate = $request->input('send_push_immediate', false);
        
        if ($sendType === 'scheduled') {
            $scheduledAt = Carbon::parse($request->input('scheduled_at'));
            $status = UserNotification::STATUS_SCHEDULED;
            
            // Validate scheduled time is in the future
            if ($scheduledAt->lte(now())) {
                return back()->with('error', 'Scheduled time must be in the future.');
            }
        }

        // Handle repeat options
        $repeatType = $request->input('repeat_type', UserNotification::REPEAT_NONE);
        $repeatInterval = null;
        $repeatDays = null;
        $repeatCount = null;
        $repeatUntil = null;
        
        if ($repeatType !== UserNotification::REPEAT_NONE) {
            $repeatInterval = $request->input('repeat_interval');
            $repeatDays = $request->input('repeat_days', []);
            $repeatCount = $request->input('repeat_count');
            
            if ($request->filled('repeat_until')) {
                $repeatUntil = Carbon::parse($request->input('repeat_until'))->endOfDay();
            }
            
            // Validate custom interval
            if ($repeatType === UserNotification::REPEAT_CUSTOM && !$repeatInterval && empty($repeatDays)) {
                return back()->with('error', 'For custom repeat, please specify either interval days or specific days.');
            }
        }

        // Start with base query for verified users only
        $query = User::where('verified', 1)
            ->where('status', 1)
            ->whereNotNull('firebase_token')
            ->where('firebase_token', '!=', '');
        
        // Track selected neighborhood IDs for nearby inclusion
        $selectedNeighborhoodIds = [];
        $includeNearby = $request->input('include_nearby_neighborhoods', false);
        
        // Apply filters based on target type
        switch ($request->target_type) {
            case 'specific_users':
                if (!$request->filled('user_ids') || empty($request->user_ids)) {
                    return back()->with('error', 'Please select at least one user.');
                }
                $query->whereIn('id', $request->user_ids);
                break;
                
            case 'by_neighborhood':
                if (!$request->filled('neighborhood_ids') || empty($request->neighborhood_ids)) {
                    return back()->with('error', 'Please select at least one neighborhood.');
                }
                
                $selectedNeighborhoodIds = $request->neighborhood_ids;
                $neighborhoodIdsToInclude = $selectedNeighborhoodIds;
                
                // Include nearby neighborhoods if requested
                if ($includeNearby) {
                    $nearbyNeighborhoodIds = $this->getNearbyNeighborhoodIds($selectedNeighborhoodIds);
                    $neighborhoodIdsToInclude = array_merge($selectedNeighborhoodIds, $nearbyNeighborhoodIds);
                    $neighborhoodIdsToInclude = array_unique($neighborhoodIdsToInclude);
                    
                    Log::info('Including nearby neighborhoods for selected neighborhoods', [
                        'selected' => $selectedNeighborhoodIds,
                        'nearby' => $nearbyNeighborhoodIds,
                        'total' => $neighborhoodIdsToInclude
                    ]);
                }
                
                $query->whereIn('neighborhood_id', $neighborhoodIdsToInclude);
                break;
                
            case 'by_city':
                if (!$request->filled('city_ids') || empty($request->city_ids)) {
                    return back()->with('error', 'Please select at least one city.');
                }
                
                // Get all neighborhoods in the selected cities
                $neighborhoodIds = Neighborhood::whereIn('city_id', $request->city_ids)
                    ->pluck('id')
                    ->toArray();
                
                if (empty($neighborhoodIds)) {
                    return back()->with('error', 'No neighborhoods found in selected cities.');
                }
                
                $selectedNeighborhoodIds = $neighborhoodIds;
                $neighborhoodIdsToInclude = $selectedNeighborhoodIds;
                
                // Include nearby neighborhoods if requested
                if ($includeNearby) {
                    $nearbyNeighborhoodIds = $this->getNearbyNeighborhoodIds($selectedNeighborhoodIds);
                    $neighborhoodIdsToInclude = array_merge($selectedNeighborhoodIds, $nearbyNeighborhoodIds);
                    $neighborhoodIdsToInclude = array_unique($neighborhoodIdsToInclude);
                    
                    Log::info('Including nearby neighborhoods for cities', [
                        'cities' => $request->city_ids,
                        'neighborhoods' => $selectedNeighborhoodIds,
                        'nearby' => $nearbyNeighborhoodIds,
                        'total' => $neighborhoodIdsToInclude
                    ]);
                }
                
                $query->whereIn('neighborhood_id', $neighborhoodIdsToInclude);
                break;
                
            case 'all_users':
                // No additional filters needed
                break;
        }
        
        // Use distinct to ensure each user gets only one notification even if they match multiple criteria
        $users = $query->distinct()->get();
        
        if ($users->isEmpty()) {
            return back()->with('error', 'No verified users found matching the criteria.');
        }
        
        $userCount = $users->count();
        $batchSize = 100; // Process 100 users at a time
        $useBatchProcessing = $userCount > $batchSize;
        
        $successCount = 0;
        $failureCount = 0;
        $notifications = [];
        $nearbyUserCount = 0;
        
        Log::info('Processing notifications for users', [
            'user_count' => $userCount,
            'target_type' => $request->target_type,
            'include_nearby' => $includeNearby,
            'send_type' => $sendType,
            'scheduled_at' => $scheduledAt,
            'repeat_type' => $repeatType,
            'use_batch_processing' => $useBatchProcessing
        ]);
        
        // If large user count and immediate send, use batch processing with jobs
        if ($useBatchProcessing && $sendType === 'immediate') {
            // Prepare base notification data
            $baseNotificationData = [
                'title' => $request->title,
                'body' => $request->body,
                'image_url' => !empty($imageUrls) ? $imageUrls : null,
                'type' => $type,
                'module' => $module,
                'action' => $notificationAction,
                'data' => array_merge(
                    $request->data ?? [],
                    [
                        'features_explore' => true,
                        'images' => !empty($imageUrls) ? $imageUrls : [],
                        'action' => $notificationAction,
                        'module' => $module,
                        'scheduled' => false,
                        'repeat_type' => $repeatType,
                    ]
                ),
                'scheduled_at' => null,
                'status' => UserNotification::STATUS_PENDING,
                'repeat_type' => $repeatType,
                'repeat_interval' => $repeatInterval,
                'repeat_days' => !empty($repeatDays) ? $repeatDays : null,
                'repeat_count' => $repeatCount,
                'repeat_until' => $repeatUntil,
                'repeat_sent_count' => 0,
                'send_push_immediate' => false,
                'sent_at' => now(),
                'delivered' => false,
                'clicked' => false
            ];
            
            // Split users into batches and dispatch jobs
            $userChunks = $users->chunk($batchSize);
            $jobCount = 0;
            
            foreach ($userChunks as $chunk) {
                $userIds = $chunk->pluck('id')->toArray();
                SendBulkNotificationJob::dispatch($userIds, $baseNotificationData, $request->get('send_push', true));
                $jobCount++;
            }
            
            \DB::commit();
            
            Log::info('Batch notification jobs dispatched', [
                'total_users' => $userCount,
                'batch_size' => $batchSize,
                'job_count' => $jobCount
            ]);
            
            $successMessage = "{$userCount} notifications queued for processing in {$jobCount} batches. ";
            $successMessage .= "Users will receive notifications shortly.";
            
            if (!empty($imageUrls)) {
                $successMessage .= " (Images: " . count($imageUrls) . ")";
            }
            
            return back()->with('success', $successMessage);
        }
        
        foreach ($users as $user) {
            try {
                // Determine if this user is from a nearby neighborhood
                $isNearbyUser = false;
                if ($includeNearby && !empty($selectedNeighborhoodIds) && $user->neighborhood_id) {
                    $isNearbyUser = !in_array($user->neighborhood_id, $selectedNeighborhoodIds);
                    if ($isNearbyUser) {
                        $nearbyUserCount++;
                    }
                }
                
                // Prepare notification data with scheduling
                $notificationData = [
                    'user_id' => $user->id,
                    'title' => $request->title,
                    'body' => $request->body,
                    'image_url' => !empty($imageUrls) ? $imageUrls : null,
                    'type' => $type,
                    'module' => $module,
                    'action' => $notificationAction,
                    'neighborhood_id' => $user->neighborhood_id,
                    'data' => array_merge(
                        $request->data ?? [],
                        [
                            'features_explore' => true,
                            'images' => !empty($imageUrls) ? $imageUrls : [],
                            'action' => $notificationAction,
                            'module' => $module,
                            'scheduled' => $sendType === 'scheduled',
                            'repeat_type' => $repeatType,
                            'repeat_interval' => $repeatInterval,
                            'repeat_days' => $repeatDays,
                            'is_nearby_neighborhood_user' => $isNearbyUser, // Track nearby neighborhood status
                        ]
                    ),
                    'scheduled_at' => $scheduledAt,
                    'status' => $status,
                    'repeat_type' => $repeatType,
                    'repeat_interval' => $repeatInterval,
                    'repeat_days' => !empty($repeatDays) ? $repeatDays : null,
                    'repeat_count' => $repeatCount,
                    'repeat_until' => $repeatUntil,
                    'repeat_sent_count' => 0,
                    'send_push_immediate' => $sendPushImmediate,
                    'sent_at' => $sendType === 'immediate' ? now() : null,
                    'delivered' => false,
                    'clicked' => false
                ];
                
                // Save notification to database
                $userNotification = UserNotification::create($notificationData);
                $notifications[] = $userNotification;
                
                // Send push notification if requested
                $sendPush = $request->get('send_push', true);
                
                // If immediate send OR scheduled but with send_push_immediate flag
                if ($sendPush && ($sendType === 'immediate' || ($sendType === 'scheduled' && $sendPushImmediate))) {
                    try {
                        $pushData = array_merge(
                            $request->data ?? [],
                            [
                                'features_explore' => true,
                                'notification_id' => $userNotification->id,
                                'type' => $type,
                                'action' => $notificationAction,
                                'module' => $module,
                                'scheduled' => $sendType === 'scheduled',
                                'scheduled_at' => $scheduledAt ? $scheduledAt->toIso8601String() : null,
                                'is_nearby_neighborhood_user' => $isNearbyUser,
                            ]
                        );
                        
                        if (!empty($imageUrls)) {
                            $pushData['image'] = $imageUrls[0];
                            $pushData['images'] = json_encode($imageUrls);
                        }
                        
                        $this->sendPushNotification(
                            $user->firebase_token,
                            $request->title,
                            $request->body,
                            $pushData
                        );
                        
                        if ($sendType === 'immediate') {
                            $userNotification->update([
                                'delivered' => true,
                                'status' => UserNotification::STATUS_SENT
                            ]);
                        }
                        
                    } catch (\Throwable $pushError) {
                        Log::error('Push notification failed', [
                            'user_id' => $user->id,
                            'error' => $pushError->getMessage()
                        ]);
                        
                        if ($sendType === 'immediate') {
                            $userNotification->update([
                                'status' => UserNotification::STATUS_FAILED
                            ]);
                        }
                    }
                }
                
                // Update verified_user_last_reminder_at for feature reminders
                if (in_array($notificationAction, [
                    UserNotification::ACTION_FEATURE_DISCOVERY,
                    UserNotification::ACTION_FEATURE_ANNOUNCEMENT,
                    UserNotification::ACTION_WEEKLY_DIGEST
                ])) {
                    $user->update([
                        'verified_user_last_reminder_at' => now()
                    ]);
                }
                
                $successCount++;
                
                Log::info('Notification created for user', [
                    'user_id' => $user->id,
                    'neighborhood_id' => $user->neighborhood_id,
                    'is_nearby' => $isNearbyUser,
                    'notification_id' => $userNotification->id,
                    'send_type' => $sendType,
                    'scheduled_at' => $scheduledAt,
                    'repeat_type' => $repeatType
                ]);
                
            } catch (\Throwable $e) {
                Log::error('Failed to process notification for user', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                $failureCount++;
            }
        }
        
        // Commit the transaction
        \DB::commit();
        
        // Prepare success message
        $successMessage = "{$successCount} " . UserNotification::getActionDisplayName($notificationAction) . " notifications ";
        
        // Add information about nearby neighborhoods if included
        if ($includeNearby && in_array($request->target_type, ['by_neighborhood', 'by_city'])) {
            $successMessage .= "(including {$nearbyUserCount} users from nearby neighborhoods) ";
        }
        
        if ($sendType === 'scheduled') {
            $scheduledTime = $scheduledAt->format('Y-m-d H:i');
            $successMessage .= "scheduled for {$scheduledTime}";
            
            if ($repeatType !== UserNotification::REPEAT_NONE) {
                $repeatInfo = UserNotification::getRepeatDisplayName($repeatType);
                if ($repeatType === UserNotification::REPEAT_CUSTOM && $repeatInterval) {
                    $repeatInfo .= " (every {$repeatInterval} days)";
                }
                $successMessage .= " with {$repeatInfo} repeat";
            }
        } else {
            $successMessage .= "sent immediately";
        }
        
        if (!empty($imageUrls)) {
            $successMessage .= " (Images: " . count($imageUrls) . ")";
        }
        
        if ($failureCount > 0) {
            $successMessage .= " | Failed: {$failureCount}";
        }
        
        // Log summary
        Log::info('Notification sending completed', [
            'target_type' => $request->target_type,
            'action' => $notificationAction,
            'module' => $module,
            'send_type' => $sendType,
            'scheduled_at' => $scheduledAt,
            'repeat_type' => $repeatType,
            'success_count' => $successCount,
            'failure_count' => $failureCount,
            'nearby_user_count' => $nearbyUserCount,
            'total_users' => $users->count(),
            'images_uploaded' => count($imageUrls),
            'include_nearby' => $includeNearby
        ]);
        
        return back()->with('success', $successMessage);
        
    } catch (\Throwable $e) {
        // Rollback the transaction on error
        \DB::rollBack();
        
        Log::error('Notification sending failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'request_data' => $request->except(['images', 'password', 'token'])
        ]);
        
        return back()->with('error', 'Failed to send notifications: ' . $e->getMessage());
    }
}

/**
 * Get nearby neighborhood IDs for given neighborhood IDs
 * This method fetches both direct and reverse relationships from DefaultNearbyNeighborhood
 */
private function getNearbyNeighborhoodIds(array $neighborhoodIds): array
{
    if (empty($neighborhoodIds)) {
        return [];
    }
    
    // Get direct nearby neighborhoods (where neighborhood_id is in our list)
    $directNearby = DefaultNearbyNeighborhood::whereIn('neighborhood_id', $neighborhoodIds)
        ->whereHas('defaultNearby', function($query) {
            $query->where('status', 1);
        })
        ->pluck('default_nearby_neighborhood_id')
        ->toArray();
    
    // Get reverse nearby neighborhoods (where default_nearby_neighborhood_id is in our list)
    $reverseNearby = DefaultNearbyNeighborhood::whereIn('default_nearby_neighborhood_id', $neighborhoodIds)
        ->whereHas('neighborhood', function($query) {
            $query->where('status', 1);
        })
        ->pluck('neighborhood_id')
        ->toArray();
    
    // Combine both lists
    $allNearby = array_merge($directNearby, $reverseNearby);
    
    // Remove any neighborhoods that are already in the original list
    $allNearby = array_diff($allNearby, $neighborhoodIds);
    
    // Return unique neighborhood IDs
    return array_unique($allNearby);
}
    /**
     * Get type from action
     */
    private function getTypeFromAction($action)
    {
        $systemActions = [
            UserNotification::ACTION_FEATURE_ANNOUNCEMENT,
            UserNotification::ACTION_WEEKLY_DIGEST,
            UserNotification::ACTION_FEATURE_DISCOVERY,
        ];
        
        if (in_array($action, $systemActions)) {
            return UserNotification::TYPE_SYSTEM;
        }
        
        if ($action === UserNotification::ACTION_REFERRAL || 
            $action === UserNotification::ACTION_REFERRAL_SUCCESS) {
            return UserNotification::TYPE_FEATURE;
        }
        
        return UserNotification::TYPE_MODULE;
    }

    /**
	 * Get module from action
	 */
	private function getModuleFromAction($action)
	{
		$moduleMap = [
			// Posts
			UserNotification::ACTION_POST_CREATE => 'Posts',
			UserNotification::ACTION_POST_LIST => 'Posts',
			
			// Events
			UserNotification::ACTION_EVENT_CREATE => 'Events',
			UserNotification::ACTION_EVENT_LIST => 'Events',
			
			// Groups
			UserNotification::ACTION_GROUP_CREATE => 'Groups',
			UserNotification::ACTION_GROUP_LIST => 'Groups',
			
			// Polls
			UserNotification::ACTION_POLL_CREATE => 'polls',
			UserNotification::ACTION_POLL_LIST => 'polls',
			
			// Business
			UserNotification::ACTION_BUSINESS_CREATE => 'Business',
			UserNotification::ACTION_BUSINESS_LIST => 'Business',
			
			// Marketplace
			UserNotification::ACTION_MARKET_CREATE => 'Market',
			UserNotification::ACTION_MARKET_LIST => 'Market',
			
			// Referral
			UserNotification::ACTION_REFERRAL => 'Referral',
			UserNotification::ACTION_REFERRAL_SUCCESS => 'Referral',
			
			// System
			UserNotification::ACTION_FEATURE_ANNOUNCEMENT => 'System',
			UserNotification::ACTION_UPDATE_ANNOUNCEMENT => 'Update',
			UserNotification::ACTION_WEEKLY_DIGEST => 'System',
			UserNotification::ACTION_FEATURE_DISCOVERY => 'System',
		];
		
		return $moduleMap[$action] ?? 'General';
	}
	
	/**
	 * Get repeat options for select dropdown
	 */
	private function getRepeatOptions()
	{
		return [
			UserNotification::REPEAT_NONE => 'No Repeat',
			UserNotification::REPEAT_DAILY => 'Daily',
			UserNotification::REPEAT_WEEKLY => 'Weekly',
			UserNotification::REPEAT_MONTHLY => 'Monthly',
			UserNotification::REPEAT_CUSTOM => 'Custom Interval',
		];
	}

	/**
	 * Get days of week for checkboxes
	 */
	private function getDaysOfWeek()
	{
		return [
			'monday' => 'Monday',
			'tuesday' => 'Tuesday',
			'wednesday' => 'Wednesday',
			'thursday' => 'Thursday',
			'friday' => 'Friday',
			'saturday' => 'Saturday',
			'sunday' => 'Sunday',
		];
	}
	
    /**
     * Send immediate push notification to verified users
     */
    public function sendVerifiedUserReminder()
    {
        try {
            Log::info('🚀 Starting verified user reminder notification');
            
            // Get all verified users with firebase token
            $users = User::where('verified', 1)
                ->where('status', 1)
                ->whereNotNull('firebase_token')
                ->get();
            
            if ($users->isEmpty()) {
                Log::info('❌ No verified users found');
                return response()->json(['message' => 'No verified users found'], 200);
            }
            
            $successCount = 0;
            $failureCount = 0;
            $notifications = [];
            
            foreach ($users as $user) {
                try {
                    // Prepare notification data
                    $title = "🚀 Explore Features!";
                    $body = "Discover amazing features in your neighborhood!";
                    
                    $notificationData = [
                        'user_id' => $user->id,
                        'title' => $title,
                        'body' => $body,
                        'type' => UserNotification::TYPE_FEATURE,
                        'module' => UserNotification::MODULE_GENERAL,
                        'neighborhood_id' => $user->neighborhood_id,
                        'data' => ['features_explore' => true],
                        'sent_at' => now(),
                        'delivered' => false,
                        'clicked' => false
                    ];
                    
                    // Save to database
                    $userNotification = UserNotification::create($notificationData);
                    $notifications[] = $userNotification;
                    
                    // Send push notification
                    try {
                        $this->sendPushNotification(
                            $user->firebase_token,
                            $title,
                            $body,
                            [
                                'features_explore' => true,
                                'notification_id' => $userNotification->id,
                                'type' => 'feature_reminder'
                            ]
                        );
                        
                        // Mark as delivered
                        $userNotification->update(['delivered' => true]);
                        
                    } catch (\Throwable $pushError) {
                        Log::error('Push notification failed for user', [
                            'user_id' => $user->id,
                            'error' => $pushError->getMessage()
                        ]);
                    }
                    
                    // ✅ Update verified_user_last_reminder_at
                    $user->update([
                        'verified_user_last_reminder_at' => now()
                    ]);
                    
                    $successCount++;
                    
                    Log::info('✅ Notification sent to verified user', [
                        'user_id' => $user->id,
                        'email' => $user->email
                    ]);
                    
                } catch (\Throwable $e) {
                    Log::error('❌ Failed to send notification to verified user', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                    $failureCount++;
                }
            }
            
            Log::info("🎯 Verified user reminders completed. Success: {$successCount}, Failed: {$failureCount}");
            
            return response()->json([
                'message' => 'Verified user reminders sent',
                'success' => $successCount,
                'failed' => $failureCount,
                'total_notifications' => count($notifications)
            ]);
            
        } catch (\Throwable $e) {
            Log::error('❌ Verified user reminder process failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Failed to send verified user reminders',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
	 * Send push notification via Firebase
	 */
	private function sendPushNotification($deviceToken, $title, $body, $data = [])
	{
		try {
			if (empty($deviceToken)) {
				throw new \Exception('Device token is empty');
			}
			
			$firebase = (new Factory)->withServiceAccount([
				"type" => "service_account",
				"project_id" => env('FIREBASE_PROJECT_ID'),
				"private_key_id" => env('FIREBASE_PRIVATE_KEY_ID'),
				"private_key" => str_replace("\\n", "\n", env('FIREBASE_PRIVATE_KEY')),
				"client_email" => env('FIREBASE_CLIENT_EMAIL'),
				"client_id" => env('FIREBASE_CLIENT_ID'),
				"auth_uri" => "https://accounts.google.com/o/oauth2/auth",
				"token_uri" => env('FIREBASE_TOKEN_URI'),
				"auth_provider_x509_cert_url" => "https://www.googleapis.com/oauth2/v1/certs",
				"client_x509_cert_url" =>
					"https://www.googleapis.com/robot/v1/metadata/x509/" .
					urlencode(env('FIREBASE_CLIENT_EMAIL')),
			]);

			$messaging = $firebase->createMessaging();
			
			// Flatten the data array to ensure all values are strings
			$flattenedData = [];
			foreach ($data as $key => $value) {
				if (is_array($value)) {
					// Convert array to JSON string for Firebase
					$flattenedData[$key] = json_encode($value);
				} elseif (is_object($value) && method_exists($value, '__toString')) {
					$flattenedData[$key] = (string) $value;
				} elseif (is_bool($value)) {
					$flattenedData[$key] = $value ? 'true' : 'false';
				} elseif (is_null($value)) {
					$flattenedData[$key] = '';
				} else {
					$flattenedData[$key] = (string) $value;
				}
			}
			
			// Add required notification fields
			$flattenedData['title'] = $title;
			$flattenedData['body'] = $body;
			$flattenedData['click_action'] = 'FLUTTER_NOTIFICATION_CLICK';
			$flattenedData['sound'] = 'default';
			
			// Create notification with data
			$message = CloudMessage::withTarget('token', $deviceToken)
				->withNotification(Notification::create($title, $body))
				->withData($flattenedData);

			$messaging->send($message);
			
			Log::info('✅ Firebase push notification sent', [
				'device_token' => substr($deviceToken, 0, 20) . '...',
				'title' => $title
			]);
			
			return true;
			
		} catch (\Throwable $e) {
			Log::error('❌ Firebase push notification failed', [
				'device_token' => substr($deviceToken, 0, 20) . '...',
				'error' => $e->getMessage(),
				'trace' => $e->getTraceAsString()
			]);
			throw $e;
		}
	}

    /**
     * Get notification statistics
     */
    public function getStats()
    {
        $totalVerifiedUsers = User::where('verified', 1)
            ->where('status', 1)
            ->count();
            
        $usersWithToken = User::where('verified', 1)
            ->where('status', 1)
            ->whereNotNull('firebase_token')
            ->count();
            
        $totalNotifications = UserNotification::count();
        
        $recentNotifications = UserNotification::with('user')
            ->whereHas('user', function($q) {
                $q->where('verified', 1);
            })
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();
            
        return response()->json([
            'stats' => [
                'total_verified_users' => $totalVerifiedUsers,
                'users_with_token' => $usersWithToken,
                'total_notifications' => $totalNotifications,
                'notification_coverage' => $usersWithToken > 0 ? 
                    round(($totalNotifications / $usersWithToken) * 100, 2) : 0
            ],
            'recent_notifications' => $recentNotifications
        ]);
    }
    
    /**
 * Count users by neighborhood OR city for AJAX request (with nearby support)
 */
public function countUsersByNeighborhood(Request $request)
{
    try {
        if (!$request->ajax()) {
            return response()->json(['error' => 'Invalid request'], 400);
        }
        
        \Log::info('countUsersByNeighborhood called', [
            'target_type' => $request->input('target_type'),
            'city_ids' => $request->input('city_ids'),
            'neighborhood_ids' => $request->input('neighborhood_ids'),
            'include_nearby' => $request->input('include_nearby')
        ]);
        
        $targetType = $request->input('target_type', 'neighborhood');
        $includeNearby = $request->input('include_nearby', false);
        
        if ($targetType === 'neighborhood') {
            $validator = Validator::make($request->all(), [
                'neighborhood_ids' => 'required|array',
                'neighborhood_ids.*' => 'exists:neighborhoods,id'
            ]);
            
            if ($validator->fails()) {
                return response()->json(['error' => 'Validation failed', 'errors' => $validator->errors()], 422);
            }
            
            $selectedNeighborhoodIds = $request->neighborhood_ids;
            $neighborhoodIdsToInclude = $selectedNeighborhoodIds;
            
            // Include nearby neighborhoods if requested
            if ($includeNearby) {
                $nearbyNeighborhoodIds = $this->getNearbyNeighborhoodIds($selectedNeighborhoodIds);
                $neighborhoodIdsToInclude = array_merge($selectedNeighborhoodIds, $nearbyNeighborhoodIds);
                $neighborhoodIdsToInclude = array_unique($neighborhoodIdsToInclude);
            }
            
            $count = User::where('verified', 1)
                ->where('status', 1)
                ->whereIn('neighborhood_id', $neighborhoodIdsToInclude)
                ->whereNotNull('firebase_token')
                ->where('firebase_token', '!=', '')
                ->distinct()
                ->count();
                
            \Log::info('Neighborhood count result', [
                'neighborhood_ids' => $selectedNeighborhoodIds,
                'include_nearby' => $includeNearby,
                'total_neighborhoods' => count($neighborhoodIdsToInclude),
                'count' => $count
            ]);
                
        } elseif ($targetType === 'city') {
            $validator = Validator::make($request->all(), [
                'city_ids' => 'required|array',
                'city_ids.*' => 'exists:cities,id'
            ]);
            
            if ($validator->fails()) {
                return response()->json(['error' => 'Validation failed', 'errors' => $validator->errors()], 422);
            }
            
            $count = User::where('verified', 1)
                ->where('status', 1)
                ->whereIn('city_id', $request->city_ids)
                ->whereNotNull('firebase_token')
                ->where('firebase_token', '!=', '')
                ->distinct()
                ->count();
                
            \Log::info('City count result', [
                'city_ids' => $request->city_ids,
                'include_nearby' => $includeNearby,
                'count' => $count
            ]);
                
        } else {
            return response()->json(['count' => 0]);
        }
        
        return response()->json(['count' => $count]);
        
    } catch (\Exception $e) {
        \Log::error('Error counting users: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'request_data' => $request->all()
        ]);
        return response()->json(['count' => 0, 'error' => $e->getMessage()], 500);
    }
}

	/**
	 * Show notification details (Admin view)
	 */
	public function show($id)
	{
		try {
			$notification = UserNotification::with([
				'user', 
				'neighborhood',
				'children' => function($query) {
					$query->orderBy('created_at', 'desc');
				}
			])->findOrFail($id);
			
			// Handle image_url which is cast as array
			$images = $notification->image_url;
			if (is_string($images)) {
				$images = json_decode($images, true) ?? [];
			}
			if (!is_array($images)) {
				$images = [];
			}
			
			// Handle data which is cast as array
			$data = $notification->data;
			if (is_string($data)) {
				$data = json_decode($data, true) ?? [];
			}
			if (!is_array($data)) {
				$data = [];
			}
			
			return view('admin.notifications.show', compact('notification', 'images', 'data'));
			
		} catch (\Exception $e) {
			Log::error('Error loading notification details: ' . $e->getMessage());
			Log::error('Stack trace: ' . $e->getTraceAsString());
			
			return back()->with('error', 'Notification not found');
		}
	}
	
	/**
	 * Send a scheduled notification immediately
	 */
	public function sendNow($id)
	{
		try {
			$notification = UserNotification::findOrFail($id);
			
			if ($notification->status !== UserNotification::STATUS_SCHEDULED) {
				return response()->json([
					'success' => false,
					'message' => 'Only scheduled notifications can be sent now.'
				], 400);
			}
			
			// Send the notification immediately
			$notification->update([
				'scheduled_at' => now(),
				'status' => UserNotification::STATUS_SENT,
				'sent_at' => now()
			]);
			
			// Send push notification if user has token
			if ($notification->user && $notification->user->firebase_token) {
				$this->sendPushNotification(
					$notification->user->firebase_token,
					$notification->title,
					$notification->body,
					array_merge(
						(array) $notification->data,
						[
							'notification_id' => $notification->id,
							'type' => $notification->type,
							'action' => $notification->action,
							'module' => $notification->module,
							'sent_immediately' => true
						]
					)
				);
				
				$notification->update(['delivered' => true]);
			}
			
			return response()->json([
				'success' => true,
				'message' => 'Notification sent successfully.'
			]);
			
		} catch (\Exception $e) {
			Log::error('Error sending notification now: ' . $e->getMessage());
			return response()->json([
				'success' => false,
				'message' => 'Failed to send notification: ' . $e->getMessage()
			], 500);
		}
	}

	/**
	 * Cancel a scheduled notification
	 */
	public function cancelScheduled($id)
	{
		try {
			$notification = UserNotification::findOrFail($id);
			
			if ($notification->status !== UserNotification::STATUS_SCHEDULED) {
				return response()->json([
					'success' => false,
					'message' => 'Only scheduled notifications can be cancelled.'
				], 400);
			}
			
			$notification->update([
				'status' => UserNotification::STATUS_CANCELLED,
				'cancelled_at' => now()
			]);
			
			return response()->json([
				'success' => true,
				'message' => 'Scheduled notification cancelled successfully.'
			]);
			
		} catch (\Exception $e) {
			Log::error('Error cancelling scheduled notification: ' . $e->getMessage());
			return response()->json([
				'success' => false,
				'message' => 'Failed to cancel notification: ' . $e->getMessage()
			], 500);
		}
	}

	/**
	 * Reschedule a notification
	 */
	public function reschedule(Request $request, $id)
	{
		$request->validate([
			'scheduled_at' => 'required|date|after_or_equal:now'
		]);
		
		try {
			$notification = UserNotification::findOrFail($id);
			
			$scheduledAt = Carbon::parse($request->scheduled_at);
			
			$notification->update([
				'scheduled_at' => $scheduledAt,
				'status' => UserNotification::STATUS_SCHEDULED
			]);
			
			return response()->json([
				'success' => true,
				'message' => 'Notification rescheduled successfully.'
			]);
			
		} catch (\Exception $e) {
			Log::error('Error rescheduling notification: ' . $e->getMessage());
			return response()->json([
				'success' => false,
				'message' => 'Failed to reschedule notification: ' . $e->getMessage()
			], 500);
		}
	}

	/**
 * Retry sending a failed notification
 */
public function retry(Request $request, $id)
{
    Log::info('Retry notification request received', [
        'notification_id' => $id,
        'user_id' => auth()->id(),
        'ip' => $request->ip()
    ]);
    
    try {
        $notification = UserNotification::findOrFail($id);
        
        Log::info('Notification found for retry', [
            'notification_id' => $notification->id,
            'current_status' => $notification->status,
            'user_id' => $notification->user_id
        ]);
        
        if (!in_array($notification->status, [UserNotification::STATUS_FAILED, UserNotification::STATUS_CANCELLED])) {
            Log::warning('Notification status not eligible for retry', [
                'notification_id' => $notification->id,
                'status' => $notification->status
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Only failed or cancelled notifications can be retried.'
            ], 400);
        }
        
        // Reset notification status
        $notification->update([
            'status' => UserNotification::STATUS_PENDING,
            'sent_at' => null,
            'delivered' => false
        ]);
        
        Log::info('Notification status reset to pending', ['notification_id' => $notification->id]);
        
        // Send push notification if user has token
        if ($notification->user && $notification->user->firebase_token) {
            try {
                Log::info('Attempting to send push notification', [
                    'user_id' => $notification->user_id,
                    'has_token' => !empty($notification->user->firebase_token)
                ]);
                
                $this->sendPushNotification(
                    $notification->user->firebase_token,
                    $notification->title,
                    $notification->body,
                    array_merge(
                        (array) $notification->data,
                        [
                            'notification_id' => $notification->id,
                            'type' => $notification->type,
                            'action' => $notification->action,
                            'module' => $notification->module,
                            'is_retry' => true
                        ]
                    )
                );
                
                $notification->update([
                    'delivered' => true,
                    'status' => UserNotification::STATUS_SENT,
                    'sent_at' => now()
                ]);
                
                Log::info('Push notification sent successfully', ['notification_id' => $notification->id]);
                
            } catch (\Throwable $pushError) {
                Log::error('Push notification failed during retry', [
                    'notification_id' => $notification->id,
                    'error' => $pushError->getMessage(),
                    'trace' => $pushError->getTraceAsString()
                ]);
                
                $notification->update([
                    'status' => UserNotification::STATUS_FAILED
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Push notification failed: ' . $pushError->getMessage()
                ], 500);
            }
        } else {
            Log::warning('User has no firebase token for notification retry', [
                'notification_id' => $notification->id,
                'user_id' => $notification->user_id
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'User has no firebase token to send notification.'
            ], 400);
        }
        
        Log::info('Notification retry completed successfully', ['notification_id' => $notification->id]);
        
        return response()->json([
            'success' => true,
            'message' => 'Notification retried successfully.'
        ]);
        
    } catch (\Exception $e) {
        Log::error('Error retrying notification: ' . $e->getMessage(), [
            'notification_id' => $id,
            'trace' => $e->getTraceAsString(),
            'request_data' => $request->all()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Failed to retry notification: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * Send a notification again to the same user
 */
public function sendAgain(Request $request, $id)
{
    try {
        Log::info('Send Again request received', [
            'notification_id' => $id,
            'user_id' => auth()->id(),
            'method' => $request->method()
        ]);
        
        $originalNotification = UserNotification::with('user')->findOrFail($id);
        
        if ($originalNotification->status !== UserNotification::STATUS_SENT) {
            return response()->json([
                'success' => false,
                'message' => 'Only successfully sent notifications can be sent again.'
            ], 400);
        }
        
        // Check if user exists
        if (!$originalNotification->user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 404);
        }
        
        if (empty($originalNotification->user->firebase_token)) {
            return response()->json([
                'success' => false,
                'message' => 'User has no firebase token.'
            ], 400);
        }
        
        // Create a copy of the notification
        $newNotification = $originalNotification->replicate();
        
        // Set new values
        $newNotification->fill([
            'status' => UserNotification::STATUS_PENDING,
            'sent_at' => null,
            'read_at' => null,
            'delivered' => false,
            'clicked' => false,
            'scheduled_at' => null,
            'repeat_sent_count' => 0,
            'parent_notification_id' => $originalNotification->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Handle JSON fields properly
        $newNotification->image_url = $originalNotification->image_url;
        $newNotification->data = $originalNotification->data;
        
        // Save the new notification
        $newNotification->save();
        
        Log::info('New notification created', [
            'original_id' => $originalNotification->id,
            'new_id' => $newNotification->id
        ]);
        
        // Try to send push notification IMMEDIATELY
        try {
            $pushData = is_array($originalNotification->data) 
                ? $originalNotification->data 
                : (json_decode($originalNotification->data, true) ?? []);
            
            $pushData = array_merge($pushData, [
                'notification_id' => $newNotification->id,
                'type' => $originalNotification->type,
                'action' => $originalNotification->action,
                'module' => $originalNotification->module,
                'is_resent' => true,
                'original_notification_id' => $originalNotification->id,
            ]);
            
            // Add image if available
            $imageUrls = $originalNotification->image_url;
            if (!empty($imageUrls)) {
                if (is_string($imageUrls)) {
                    $imageUrls = json_decode($imageUrls, true) ?? [];
                }
                if (is_array($imageUrls) && count($imageUrls) > 0) {
                    $pushData['image'] = $imageUrls[0];
                }
            }
            
            // Send push notification immediately
            $this->sendPushNotification(
                $originalNotification->user->firebase_token,
                $originalNotification->title,
                $originalNotification->body,
                $pushData
            );
            
            // Update notification status to sent
            $newNotification->update([
                'status' => UserNotification::STATUS_SENT,
                'sent_at' => now(),
                'delivered' => true
            ]);
            
            Log::info('Notification sent again successfully', [
                'notification_id' => $newNotification->id,
                'user_id' => $originalNotification->user_id
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Notification sent again successfully!',
                'new_notification_id' => $newNotification->id,
                'sent_at' => now()->toDateTimeString()
            ]);
            
        } catch (\Throwable $pushError) {
            Log::error('Push notification failed', [
                'notification_id' => $newNotification->id,
                'error' => $pushError->getMessage()
            ]);
            
            $newNotification->update([
                'status' => UserNotification::STATUS_FAILED
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Push notification failed: ' . $pushError->getMessage()
            ], 500);
        }
        
    } catch (\Exception $e) {
        Log::error('Error in sendAgain method', [
            'notification_id' => $id,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Server error: ' . $e->getMessage()
        ], 500);
    }
}
}