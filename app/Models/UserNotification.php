<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'body',
        'image_url',
        'type',
        'module',
        'action',
        'data',
        'neighborhood_id',
        'sent_at',
        'read_at',
        'delivered',
        'clicked',
        // NEW SCHEDULING FIELDS
        'scheduled_at',
        'repeat_type',
        'repeat_interval',
        'repeat_days',
        'repeat_until',
        'repeat_count',
        'repeat_sent_count',
        'status',
        'parent_notification_id',
        'send_push_immediate',
    ];

    protected $casts = [
        'image_url' => 'array',
        'data' => 'array',
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
        'delivered' => 'boolean',
        'clicked' => 'boolean',
        'scheduled_at' => 'datetime',
        'repeat_days' => 'array',
        'repeat_until' => 'datetime',
        'repeat_count' => 'integer',
        'repeat_sent_count' => 'integer',
        'send_push_immediate' => 'boolean',
    ];

    /**
     * Module types
     */
    const MODULE_BUSINESS = 'business';
    const MODULE_EVENTS = 'events';
    const MODULE_POSTS = 'posts';
    const MODULE_POLLS = 'polls';
    const MODULE_GROUPS = 'groups';
    const MODULE_MARKET = 'market';
    const MODULE_GENERAL = 'general';
    const MODULE_REFERRAL = 'referral';
    const MODULE_SYSTEM = 'system';

    /**
     * Notification types
     */
    const TYPE_SYSTEM = 'system';
    const TYPE_FEATURE = 'feature';
    const TYPE_MODULE = 'module';
    const TYPE_NEIGHBORHOOD = 'neighborhood';

    /**
     * Action types for each module
     */
    const ACTION_POST_CREATE = 'post_create';
    const ACTION_POST_LIST = 'post_list';
    const ACTION_EVENT_CREATE = 'event_create';
    const ACTION_EVENT_LIST = 'event_list';
    const ACTION_GROUP_CREATE = 'group_create';
    const ACTION_GROUP_LIST = 'group_list';
    const ACTION_POLL_CREATE = 'poll_create';
    const ACTION_POLL_LIST = 'poll_list';
    const ACTION_BUSINESS_CREATE = 'business_create';
    const ACTION_BUSINESS_LIST = 'business_list';
    const ACTION_MARKET_CREATE = 'market_create';
    const ACTION_MARKET_LIST = 'market_list';
    const ACTION_REFERRAL = 'referral';
    const ACTION_REFERRAL_SUCCESS = 'referral_success';
    const ACTION_FEATURE_ANNOUNCEMENT = 'feature_announcement';
	const ACTION_UPDATE_ANNOUNCEMENT = 'update_announcement';
    const ACTION_WEEKLY_DIGEST = 'weekly_digest';
    const ACTION_FEATURE_DISCOVERY = 'feature_discovery';

    /**
     * Scheduling Status Types
     */
    const STATUS_PENDING = 'pending';
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_SENT = 'sent';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_FAILED = 'failed';

    /**
     * Repeat Types
     */
    const REPEAT_NONE = 'none';
    const REPEAT_DAILY = 'daily';
    const REPEAT_WEEKLY = 'weekly';
    const REPEAT_MONTHLY = 'monthly';
    const REPEAT_CUSTOM = 'custom';

    /**
	 * Get module display name
	 */
	public static function getModuleDisplayName($module)
	{
		$modules = [
			'Posts' => 'Posts',
			'Events' => 'Events',
			'Groups' => 'Groups',
			'polls' => 'Polls',
			'Business' => 'Business',
			'Market' => 'Marketplace',
			'Referral' => 'Referral',
			'System' => 'System',
			'General' => 'General',
			// Keep lowercase versions for backward compatibility
			'posts' => 'Posts',
			'events' => 'Events',
			'groups' => 'Groups',
			'business' => 'Business',
			'market' => 'Marketplace',
			'referral' => 'Referral',
			'system' => 'System',
			'general' => 'General',
		];
		
		return $modules[$module] ?? ucfirst($module);
	}

    /**
     * Get action display name
     */
    public static function getActionDisplayName($action)
    {
        $actions = [
            // Posts
            self::ACTION_POST_CREATE => 'Post Creation',
            self::ACTION_POST_LIST => 'New Posts Listing',
            
            // Events
            self::ACTION_EVENT_CREATE => 'Event Creation',
            self::ACTION_EVENT_LIST => 'Upcoming Events',
            
            // Groups
            self::ACTION_GROUP_CREATE => 'Group Creation',
            self::ACTION_GROUP_LIST => 'Groups Nearby',
            
            // Polls
            self::ACTION_POLL_CREATE => 'Poll Creation',
            self::ACTION_POLL_LIST => 'Active Polls',
            
            // Business
            self::ACTION_BUSINESS_CREATE => 'Business Creation',
            self::ACTION_BUSINESS_LIST => 'Business Listing',
            
            // Marketplace
            self::ACTION_MARKET_CREATE => 'Items for Sale',
            self::ACTION_MARKET_LIST => 'Item Listing',
            
            // Referral
            self::ACTION_REFERRAL => 'Refer a Friend',
            self::ACTION_REFERRAL_SUCCESS => 'Referral Successful',
            
            // System
            self::ACTION_FEATURE_ANNOUNCEMENT => 'Feature Announcement',
			self::ACTION_UPDATE_ANNOUNCEMENT => 'Update Announcement',
            self::ACTION_WEEKLY_DIGEST => 'Weekly Digest',
            self::ACTION_FEATURE_DISCOVERY => 'Feature Discovery',
        ];
        
        return $actions[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }

    /**
     * Get repeat type display name
     */
    public static function getRepeatDisplayName($repeatType)
    {
        $repeatTypes = [
            self::REPEAT_NONE => 'No Repeat',
            self::REPEAT_DAILY => 'Daily',
            self::REPEAT_WEEKLY => 'Weekly',
            self::REPEAT_MONTHLY => 'Monthly',
            self::REPEAT_CUSTOM => 'Custom',
        ];
        
        return $repeatTypes[$repeatType] ?? ucfirst($repeatType);
    }

    /**
     * Get status display name
     */
    public static function getStatusDisplayName($status)
    {
        $statuses = [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_SCHEDULED => 'Scheduled',
            self::STATUS_SENT => 'Sent',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_FAILED => 'Failed',
        ];
        
        return $statuses[$status] ?? ucfirst($status);
    }

    /**
     * Get all available actions grouped by module
     */
    public static function getActionsByModule()
    {
        return [
            self::MODULE_POSTS => [
                self::ACTION_POST_CREATE => 'Post Creation',
                self::ACTION_POST_LIST => 'New Posts Listing',
            ],
            self::MODULE_EVENTS => [
                self::ACTION_EVENT_CREATE => 'Event Creation',
                self::ACTION_EVENT_LIST => 'Upcoming Events',
            ],
            self::MODULE_GROUPS => [
                self::ACTION_GROUP_CREATE => 'Group Creation',
                self::ACTION_GROUP_LIST => 'Groups Nearby',
            ],
            self::MODULE_POLLS => [
                self::ACTION_POLL_CREATE => 'Poll Creation',
                self::ACTION_POLL_LIST => 'Active Polls',
            ],
            self::MODULE_BUSINESS => [
                self::ACTION_BUSINESS_CREATE => 'Business Creation',
                self::ACTION_BUSINESS_LIST => 'Business Listing',
            ],
            self::MODULE_MARKET => [
                self::ACTION_MARKET_CREATE => 'Items for Sale',
                self::ACTION_MARKET_LIST => 'Item Listing',
            ],
            self::MODULE_REFERRAL => [
                self::ACTION_REFERRAL => 'Refer a Friend',
                self::ACTION_REFERRAL_SUCCESS => 'Referral Successful',
            ],
            self::MODULE_SYSTEM => [
                self::ACTION_FEATURE_ANNOUNCEMENT => 'Feature Announcement',
				self::ACTION_UPDATE_ANNOUNCEMENT => 'Update Announcement',
                self::ACTION_WEEKLY_DIGEST => 'Weekly Digest',
                self::ACTION_FEATURE_DISCOVERY => 'Feature Discovery',
            ],
        ];
    }

    /**
     * Get the user that owns the notification
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the neighborhood associated with the notification
     */
    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id', 'id');
    }

    /**
     * Get related post
     */
    public function post()
    {
        return $this->belongsTo(Post::class, 'reference_id');
    }

    /**
     * Get related event
     */
    public function event()
    {
        return $this->belongsTo(Event::class, 'reference_id');
    }

    /**
     * Get related group
     */
    public function group()
    {
        return $this->belongsTo(Group::class, 'reference_id');
    }

    /**
     * Get related poll
     */
    public function poll()
    {
        return $this->belongsTo(Poll::class, 'reference_id');
    }

    /**
     * Get related business
     */
    public function business()
    {
        return $this->belongsTo(Business::class, 'reference_id');
    }

    /**
     * Get related market listing
     */
    public function marketListing()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'reference_id');
    }

    /**
     * Get parent notification
     */
    public function parent()
    {
        return $this->belongsTo(UserNotification::class, 'parent_notification_id');
    }

    /**
     * Get child notifications
     */
    public function children()
    {
        return $this->hasMany(UserNotification::class, 'parent_notification_id');
    }

    /**
     * Scope for unread notifications
     */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /**
     * Scope for read notifications
     */
    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    /**
     * Scope for specific module
     */
    public function scopeModule($query, $module)
    {
        return $query->where('module', $module);
    }

    /**
     * Scope for specific action
     */
    public function scopeAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope for scheduled notifications
     */
    public function scopeScheduled($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>', now());
    }

    /**
     * Scope for pending notifications ready to send
     */
    public function scopeReadyToSend($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED)
            ->where('scheduled_at', '<=', now());
    }

    /**
     * Scope for sent notifications
     */
    public function scopeSent($query)
    {
        return $query->where('status', self::STATUS_SENT);
    }

    /**
     * Scope for cancelled notifications
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /**
     * Check if notification can be repeated
     */
    public function canRepeat(): bool
    {
        if ($this->repeat_type === self::REPEAT_NONE) {
            return false;
        }

        if ($this->repeat_until && now()->gt($this->repeat_until)) {
            return false;
        }

        if ($this->repeat_count && $this->repeat_sent_count >= $this->repeat_count) {
            return false;
        }

        return true;
    }

    /**
     * Calculate next scheduled time
     */
    public function calculateNextSchedule(): ?\DateTime
    {
        if (!$this->canRepeat()) {
            return null;
        }

        $lastSent = $this->sent_at ?? $this->scheduled_at ?? now();
        $nextDate = clone $lastSent;

        switch ($this->repeat_type) {
            case self::REPEAT_DAILY:
                $nextDate->modify("+1 day");
                break;
                
            case self::REPEAT_WEEKLY:
                $nextDate->modify("+1 week");
                break;
                
            case self::REPEAT_MONTHLY:
                $nextDate->modify("+1 month");
                break;
                
            case self::REPEAT_CUSTOM:
                if ($this->repeat_interval) {
                    $nextDate->modify("+{$this->repeat_interval} days");
                } elseif ($this->repeat_days && count($this->repeat_days) > 0) {
                    // Find next available day from repeat_days
                    $daysOfWeek = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
                    $currentDay = strtolower($nextDate->format('l'));
                    
                    // Try to find next day within 7 days
                    for ($i = 1; $i <= 7; $i++) {
                        $nextDate->modify("+1 day");
                        $nextDay = strtolower($nextDate->format('l'));
                        if (in_array($nextDay, $this->repeat_days)) {
                            break;
                        }
                    }
                }
                break;
        }

        return $nextDate;
    }

    /**
     * Get formatted schedule info
     */
    public function getScheduleInfoAttribute(): string
    {
        if ($this->status === self::STATUS_SENT) {
            return "Sent at: " . $this->sent_at->format('Y-m-d H:i');
        }

        if ($this->status === self::STATUS_SCHEDULED && $this->scheduled_at) {
            $info = "Scheduled for: " . $this->scheduled_at->format('Y-m-d H:i');
            
            if ($this->repeat_type !== self::REPEAT_NONE) {
                $info .= " (Repeat: " . self::getRepeatDisplayName($this->repeat_type) . ")";
            }
            
            return $info;
        }

        return "Immediate";
    }

    /**
     * Mark as read
     */
    public function markAsRead()
    {
        if (!$this->read_at) {
            $this->update([
                'read_at' => now(),
                'clicked' => true
            ]);
        }
        return $this;
    }
}