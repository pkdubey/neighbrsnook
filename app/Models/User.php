<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use App\Traits\ConvertsNullToEmpty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Relations\HasMany;


class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, ConvertsNullToEmpty;

    public static function boot()
    {
        parent::boot();

        static::deleting(function ($user) {
            $user->welcomes()->delete();
            $user->welcomeActions()->delete();
            $user->approval()?->delete();
            $user->awaiting()?->delete();
            $user->nearbyNeighborhoods()->delete();
            $user->posts()->delete();
            $user->groups()->delete();
            $user->markets()->delete();
            $user->businesses()->delete();
            $user->businessRatings()->delete();
            $user->businessReviews()->delete();
            $user->groupChats()->delete();
            $user->favoritePosts()->delete();
            $user->favoriteGroups()->delete();
            $user->favoriteEvents()->delete();
            $user->favoriteBusiness()->delete();
            $user->favoritePolls()->delete();
            $user->events()->delete();
            $user->pollFavourites()->delete();
            $user->sentDirectMessages()->delete();
            $user->receivedDirectMessages()->delete();
            $user->blocks()->delete();
            $user->blockedBy()->delete();
            $user->sponsorPosts()->delete();
            $user->notifications()->delete();
            $user->hiddenNotifications()->delete();
            $user->userNotifications()->delete(); // Add this line
            $user->deactivation()?->delete();
            $user->deletionRequest()?->delete();
            $user->interests()->detach();
            $user->professions()->detach();
            $user->reasons()->detach();
        });
    }


    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'phone_no',
        'password',
        'terms',
        'status',
        'verified',
        'unverified',
        'hold_status',
        'init_status',
        'init_at',
        'first_step',
        'second_step',
        'third_step',
        'popup_verified_status',
        'doc_status',
        'badge',
        'remarks',
        'userpic',
        'owner_pic',
        'dob',
        'neighborhood_id',
        'latitude',
        'longitude',
        'address',
        'address_line_one',
        'address_line_two',
        'doc_text',
        'address_text',
        'text_name',
        'text_dob',
        'doc_ocr_status',
        'match_ocr_status',
        'name_ocr_status',
        'dob_ocr_status',
        'country_id',
        'state_id',
        'city_id',
        'pincode',
        'gender',
        'emer_phone',
        'passport',
        'aadhar',
        'voter_id',
        'driving_license',
        'rent_docs',
        'electricity_bill',
        'phone_bill',
        'email_verified_at',
        'firebase_token',
        'last_reminder_sent_at',
        'verified_user_last_reminder_at',
        'is_salesperson',
        'first_step_at',
        'second_step_at',
        'third_step_at',
        'user_updated_at',
        'restricted',
        'referred_status',
        'digilocker_verified',
        'digilocker_kyc_data',
        'digilocker_documents',
        'digilocker_downloaded_documents',
        'digilocker_verified_at',
    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'dob' => 'date',
        'terms' => 'boolean',
        'referred_status' => 'boolean',
        'status' => 'boolean',
        'init_status' => 'boolean',
        'first_step' => 'boolean',
        'second_step' => 'boolean',
        'third_step' => 'boolean',
        'verified' => 'boolean',
        'owner_pic' => 'boolean',
        'unverified'  => 'boolean',
        'hold_status' => 'boolean',
        'rejected'  => 'boolean',
        'popup_verified_status' => 'boolean',
        'doc_status'  => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'rent_docs' => 'json',
        'aadhar' => 'json',
        'passport' => 'json',
        'voter_id' => 'json',
        'driving_license' => 'json',
        'electricity_bill'  => 'json',
        'phone_bill'  => 'json',
        'restricted' => 'boolean',
        'digilocker_verified' => 'boolean',
        'digilocker_kyc_data' => 'array',
        'digilocker_documents' => 'array',
        'digilocker_downloaded_documents' => 'array',
        'digilocker_verified_at' => 'datetime',
        'doc_ocr_status' => 'boolean',
        'match_ocr_status' => 'boolean',
        'name_ocr_status' => 'boolean',
        'dob_ocr_status' => 'boolean',
        'verified_user_last_reminder_at' => 'datetime',
    ];

    public function chatBotFlows()
    {
        return $this->hasMany(ChatBotFlow::class, 'user_id');
    }
    public function userLog()
    {
        return $this->hasMany(UserFlowLog::class, 'user_id');
    }

    public function firebaseData()
    {
        return $this->hasMany(FirebaseData::class, 'user_id');
    }

    public function whatsappUserStatus()
    {
        return $this->hasOne(WhatsappUserStatus::class, 'user_id');
    }

    public function latestfirebaseData()
    {
        return $this->hasOne(FirebaseData::class, 'user_id')
            ->latestOfMany(); // 👈 ye magic karega
    }

    public function awaitHistories()
    {
        return $this->hasMany(AwaitHistory::class, 'user_id', 'id');
    }


    public function neighborhoodRequests()
    {
        return $this->hasOne(UserNeighborhoodRequest::class, 'user_id');
    }


    public function activeReachoutRequest()
    {
        return $this->hasOne(UserNeighborhoodRequest::class, 'user_id')
            ->where('reachout', 1)
            ->latest();
    }

    public function forlocation()
    {
        return $this->hasOne(UserNeighborhoodRequest::class, 'user_id')
            ->where('reachout', 0)
            ->latest();
    }

    public function RequestLocation()
    {
        return $this->hasOne(UserNeighborhoodRequest::class, 'user_id')
            ->latest('updated_at');
    }

    // User.php
    public function currentLocation()
    {
        return $this->hasOne(UserCurrentLocation::class, 'user_id');
    }

    public function welcomes()
    {
        return $this->hasMany(\App\Models\Welcome::class, 'user_id');
    }


    public function welcomeActions()
    {
        return $this->hasMany(\App\Models\WelcomeAction::class, 'user_id');
    }


    public function getDocumentsAttribute()
    {
        return [
            'passport'         => $this->passport,
            'aadhar'           => $this->aadhar,
            'voter_id'         => $this->voter_id,
            'driving_license'  => $this->driving_license,
            'rent_docs'        => $this->rent_docs,
            'electricity_bill' => $this->electricity_bill,
        ];
    }
    public function Neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id', 'id');
    }

    public function City()
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }

    public function State()
    {
        return $this->belongsTo(State::class, 'state_id', 'id');
    }

    public function Country()
    {
        return $this->belongsTo(Country::class, 'country_id', 'id');
    }


    public function approval()
    {
        return $this->hasOne(Approval::class, 'user_id', 'id');
    }

    public function awaiting()
    {
        return $this->hasOne(Awaiting::class, 'user_id', 'id');
    }

    public function holds()
    {
        return $this->hasMany(UserHold::class, 'user_id', 'id');
    }

    public function latestHold()
    {
        return $this->hasOne(UserHold::class, 'user_id', 'id')->latestOfMany();
    }


    public function nearbyNeighborhoods()
    {
        return $this->hasMany(NearbyNeighborhood::class, 'user_id');
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }


    public function polls()
    {
        return $this->hasMany(Poll::class);
    }

    public function groups()
    {
        return $this->hasMany(Group::class);
    }

    public function markets()
    {
        return $this->hasMany(MarketplaceProduct::class);
    }

    public function businesses()
    {
        return $this->hasMany(Business::class);
    }

    public function businessRatings()
    {
        return $this->hasMany(BusinessRating::class);
    }

    public function businessReviews()
    {
        return $this->hasMany(BusinessReview::class);
    }

    public function groupChats()
    {
        return $this->hasMany(GroupChat::class);
    }

    public function favoritePosts()
    {
        return $this->hasMany(PostFavorite::class);
    }

    public function favoritePolls()
    {
        return $this->hasMany(PollFavourite::class);
    }

    public function favoriteGroups()
    {
        return $this->hasMany(GroupFavourite::class);
    }

    public function favoriteEvents()
    {
        return $this->hasMany(EventFavourite::class);
    }
    public function favoriteBusiness()
    {
        return $this->hasMany(BusinessFavourite::class);
    }


    public function events()
    {
        return $this->hasMany(Event::class, 'user_id', 'id');
    }

    public function emojiByUser($userId)
    {
        return $this->emojis()->where('user_id', $userId)->first();
    }

    public function percentage($relation)
    {
        $userCount = $this->$relation()->count(); // User's own posts/markets/etc.

        $neighborhood = $this->neighborhood;

        if (!$neighborhood) {
            return 0;
        }

        $modelMap = [
            'posts' => \App\Models\Post::class,
            'markets' => \App\Models\MarketplaceProduct::class,
            'events' => \App\Models\Event::class,
            'businesses' => \App\Models\Business::class,
            'groups' => \App\Models\Group::class,
        ];

        if (!isset($modelMap[$relation])) {
            return 0;
        }

        $modelClass = $modelMap[$relation];

        $totalCount = $modelClass::where('neighborhood_id', $neighborhood->id)->count();

        if ($totalCount == 0) {
            return 0;
        }

        return round(($userCount / $totalCount) * 100, 2); // returns percentage to 2 decimal places
    }

    // In App\Models\User.php

    public function interests()
    {
        return $this->belongsToMany(\App\Models\Interest::class, 'user_intrest');
    }

    public function professions()
    {
        return $this->belongsToMany(\App\Models\Profession::class, 'user_profession');
    }

    public function reasons()
    {
        return $this->belongsToMany(\App\Models\Reason::class, 'user_reason');
    }

    // User.php (User model)
    public function pollFavourites()
    {
        return $this->hasMany(PollFavourite::class);
    }

    public function sentDirectMessages()
    {
        return $this->hasMany(DirectMessage::class, 'from_user_id');
    }

    public function receivedDirectMessages()
    {
        return $this->hasMany(DirectMessage::class, 'to_user_id');
    }

    // Jo users maine block kiye hain

    public function blocks(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocker_id');
    }

    public function blockedBy(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocked_id');
    }
    // Check kare kya maine ye user block kiya hai
    public function hasBlocked(User $user): bool
    {
        return $this->blocks()->where('blocked_id', $user->id)->exists();
    }

    // Check kare kya ye user ne mujhe block kiya hai
    public function isBlockedBy(User $user): bool
    {
        return $this->blockedBy()->where('blocker_id', $user->id)->exists();
    }

    public function sponsorPosts()
    {
        return $this->hasMany(SponsorPost::class);
    }
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function hiddenNotifications()
    {
        return $this->hasMany(HiddenNotification::class);
    }

    // In App\Models\User.php

    public function deactivation()
    {
        return $this->hasOne(UserDeactivation::class);
    }

    public function deletionRequest()
    {
        return $this->hasOne(UserDeletionRequest::class);
    }

    public function emailVerificationLogs()
    {
        return $this->hasMany(EmailVerificationLog::class, 'user_id');
    }

    public function defaultSettings()
    {
        return $this->hasOne(UserDefaultSetting::class, 'user_id');
    }

    public function devices()
    {
        return $this->hasMany(UserDevice::class);
    }

    public function latestDevice()
    {
        return $this->hasOne(UserDevice::class)->latestOfMany();
    }

    public function emailNotifications()
    {
        return $this->hasMany(UserEmailNotification::class);
    }

    /**
     * Referrals created by this user
     */
    public function referralsCreated()
    {
        return $this->hasMany(Referral::class, 'referrer_user_id', 'id');
    }

    /**
     * Referrals that were completed with this user
     */
    public function referralUsedFor()
    {
        return $this->hasOne(Referral::class, 'referred_user_id', 'id');
    }

    /**
     * Check if user was referred
     */
    public function wasReferred()
    {
        return $this->referralUsedFor()->exists();
    }

    /**
     * Get the referrer of this user
     */
    public function getReferrer()
    {
        return $this->referralUsedFor()?->referrerUser;
    }

    /**
     * Get referral statistics for this user
     */
    public function getReferralStatsOptimized()
    {
        return $this->referralsCreated()
            ->selectRaw('
				COUNT(*) as total,
				SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending,
				SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
				SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected,
				SUM(CASE WHEN status = "expired" THEN 1 ELSE 0 END) as expired
			')
            ->first();
    }

    /**
     * Get referrer and validate neighborhood
     * Returns array with validation status and message
     */
    public function validateReferralNeighborhood($selected_neighborhood_id = null)
    {
        $response = [
            'referrer_neighbourhood_status' => 1,
            'referrer_msg' => '',
            'referrer_user_id' => null,
        ];

        // Check if user has a referral by phone
        if (empty($this->phone_no)) {
            return $response;
        }

        $referral = Referral::where('referred_phone', $this->phone_no)
            ->with('referrerUser.nearbyNeighborhoods')
            ->first();

        if (!$referral || !$referral->referrerUser) {
            return $response;
        }

        $referrer = $referral->referrerUser;
        $response['referrer_user_id'] = $referrer->id;

        // Build list of allowed neighborhood IDs
        $allowed_ids = [];

        // Add primary neighborhood
        if ($referrer->neighborhood_id) {
            $allowed_ids[] = (string)$referrer->neighborhood_id;
        }

        // Add nearby neighborhoods
        $nearby = $referrer->nearbyNeighborhoods()
            ->where('status', 1)
            ->pluck('neighborhood_id')
            ->toArray();

        foreach ($nearby as $id) {
            $allowed_ids[] = (string)$id;
        }

        $allowed_ids = array_unique($allowed_ids);

        // Validate if neighborhoods provided
        if (!empty($allowed_ids) && !empty($selected_neighborhood_id)) {
            $user_nbd = (string)$selected_neighborhood_id;
            $response['referrer_neighbourhood_status'] = in_array($user_nbd, $allowed_ids, true) ? 1 : 0;

            if ($response['referrer_neighbourhood_status'] === 0) {
                $response['referrer_msg'] = "Since you have chosen a different neighbourhood than that indicated by your referrer, we will need to verify your address with a govt ID. Do you wish to proceed?";
            }
        } else {
            // No data to validate, allow pass
            $response['referrer_neighbourhood_status'] = 1;
            $response['referrer_msg'] = '';
        }

        return $response;
    }

    /**
     * ✅ BEST PRACTICE: Check if user is eligible to create referrals
     * 
     * A user can refer only if:
     * 1. User is verified (verification step completed)
     * 2. User has uploaded government documents
     * 3. Admin has approved/verified the user
     * 
     * Returns: ['can_refer' => bool, 'message' => string, 'reason_code' => string]
     */
    public function canRefer(): array
    {
        // CHECK 1: User must be verified
        if ((int)($this->verified ?? 0) !== 1) {
            return [
                'can_refer' => false,
                'message' => 'Your account verification is incomplete. Please complete all registration steps first.',
                'reason_code' => 'verification_incomplete'
            ];
        }

        // CHECK 2: User must have uploaded documents
        $hasDocuments = $this->hasUploadedDocuments();
        if (!$hasDocuments) {
            return [
                'can_refer' => false,
                'message' => 'You\'re a referral user, so kindly upload any government ID. After Neighbrsnook approves, you will be able to refer.',
                'reason_code' => 'no_documents_uploaded'
            ];
        }

        // CHECK 3: User must have an Approval record (documents uploaded)
        $approval = $this->approval;

        if (!$approval) {
            return [
                'can_refer' => false,
                'message' => 'You\'re a referral user, so kindly upload any government ID. After Neighbrsnook approves, you will be able to refer.',
                'reason_code' => 'no_approval_record'
            ];
        }

        // CHECK 4: Admin must have verified the documents (verified_by must be set)
        if (empty($approval->verified_by)) {
            return [
                'can_refer' => false,
                'message' => 'Your documents are under review. Please wait for admin approval before you can refer.',
                'reason_code' => 'pending_admin_verification'
            ];
        }

        // CHECK 5: The admin who verified must still exist
        if (!Admin::where('id', $approval->verified_by)->exists()) {
            return [
                'can_refer' => false,
                'message' => 'Your account verification has an issue. Please contact support.',
                'reason_code' => 'invalid_verifier'
            ];
        }

        return [
            'can_refer' => true,
            'message' => 'You are eligible to refer.',
            'reason_code' => 'eligible'
        ];
    }

    /**
     * ✅ Helper: Check if user has uploaded any documents
     */
    private function hasUploadedDocuments(): bool
    {
        $hasAadhar = !empty($this->aadhar) && $this->aadhar !== '[]';
        $hasPassport = !empty($this->passport) && $this->passport !== '[]';
        $hasVoterId = !empty($this->voter_id) && $this->voter_id !== '[]';
        $hasDrivingLicense = !empty($this->driving_license) && $this->driving_license !== '[]';
        $hasRentDocs = !empty($this->rent_docs) && $this->rent_docs !== '[]';
        $hasElectricityBill = !empty($this->electricity_bill) && $this->electricity_bill !== '[]';


        return $hasAadhar || $hasPassport || $hasVoterId || $hasDrivingLicense || $hasRentDocs || $hasElectricityBill;
    }

    /**
     * ✅ Helper: Get referral status for UI/debugging
     */
    public function getReferralStatus(): array
    {
        $approval = $this->approval;

        return [
            'verified' => (bool)$this->verified,
            'has_documents' => $this->hasUploadedDocuments(),
            'has_approval' => (bool)$approval,
            'admin_verified' => $approval ? (bool)$approval->verified_by : false,
            'status' => $this->canRefer()['reason_code']
        ];
    }

    /**
     * ✅ Public method to check if user has uploaded any documents
     * This can be called from controllers
     */
    public function hasDocuments(): bool
    {
        $documents = $this->documents; // Uses the getDocumentsAttribute() accessor

        foreach ($documents as $document) {
            if (!empty($document) && $document !== '[]') {
                return true;
            }
        }

        return false;
    }

    /**
     * ✅ Get document status for display
     */
    public function getDocumentStatus(): array
    {
        $documents = $this->documents;
        $status = [];

        foreach ($documents as $key => $value) {
            $status[$key] = !empty($value) && $value !== '[]';
        }

        return $status;
    }

    /**
     * Get user notifications (not Laravel's notifications)
     */
    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    /**
     * Get unread user notifications count
     */
    public function unreadUserNotificationsCount()
    {
        return $this->userNotifications()->unread()->count();
    }

    public function conversations()
    {
        return $this->hasMany(UserConversation::class)->latest();
    }

    public function latestConversation()
    {
        return $this->hasOne(UserConversation::class)->latestOfMany();
    }
}
