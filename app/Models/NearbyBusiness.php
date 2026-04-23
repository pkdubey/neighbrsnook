<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusiness extends Model
{
    use HasFactory;

    protected $table = 'nearby_businesses';

    protected $fillable = [
        'user_id',
        'category_id',
        'subcategory_id',
        'neighborhood_id',
        'name',
		'owner_name',
        'slug',
        'description',
        'address',
        'latitude',
        'longitude',
        'phone',
        'email',
        'website',
        'timing',
        'featured_image',
		'rating',           // Add this line
		'total_ratings',
        'status',
        'rejected',
        'active_status',
        'created_by_type',
        'approved_at',
        'approved_by',
		'source',
        'rejection_reason'
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'status' => 'integer',
        'rejected' => 'boolean',
        'active_status' => 'boolean',
        'approved_at' => 'datetime',
		'rating' => 'decimal:2',        // Add this line
		'total_ratings' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(NearbyBusinessCategory::class, 'category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(NearbyBusinessSubcategory::class, 'subcategory_id');
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function galleryImages()
    {
        return $this->hasMany(NearbyBusinessGalleryImage::class, 'business_id')->orderBy('sort_order');
    }

    public function documents()
    {
        return $this->hasMany(NearbyBusinessDocument::class, 'business_id');
    }

    public function verifiedDocuments()
    {
        return $this->hasMany(NearbyBusinessDocument::class, 'business_id')->where('verified', true);
    }

    public function mandatoryDocuments()
    {
        return $this->hasMany(NearbyBusinessDocument::class, 'business_id')
            ->whereIn('document_type', function($query) {
                $query->select('slug')
                    ->from('nearby_document_types')
                    ->where('is_mandatory', true);
            });
    }

    public function documentTypes()
    {
        return $this->belongsToMany(NearbyDocumentType::class, 'nearby_business_documents', 'business_id', 'document_type', 'id', 'slug')
            ->withPivot(['document_file', 'document_number', 'expiry_date', 'verified', 'verified_at', 'verified_by']);
    }

    public function offers()
    {
        return $this->hasMany(NearbyBusinessOffer::class, 'business_id');
    }

    public function activeOffers()
    {
        return $this->hasMany(NearbyBusinessOffer::class, 'business_id')->where('status', true);
    }

    public function validOffers()
    {
        $now = now()->startOfDay();
        
        return $this->hasMany(NearbyBusinessOffer::class, 'business_id')
            ->where('status', true)
            ->where(function($q) use ($now) {
                $q->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', $now);
            })
            ->where(function($q) use ($now) {
                $q->whereNull('valid_to')
                  ->orWhere('valid_to', '>=', $now);
            });
    }

    public function featuredOffers()
    {
        return $this->hasMany(NearbyBusinessOffer::class, 'business_id')
            ->where('featured', true)
            ->where('status', true);
    }

    public function ratings()
    {
        return $this->hasMany(NearbyBusinessRating::class, 'business_id');
    }

    public function reviews()
    {
        return $this->hasMany(NearbyBusinessReview::class, 'business_id');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    // New Relationships for Menu
    public function menuCategories()
    {
        return $this->hasMany(NearbyBusinessMenuCategory::class, 'business_id')->orderBy('sort_order');
    }

    public function menuItems()
    {
        return $this->hasMany(NearbyBusinessMenu::class, 'business_id')->orderBy('sort_order');
    }

    public function popularMenuItems()
    {
        return $this->hasMany(NearbyBusinessMenu::class, 'business_id')
            ->where('is_popular', true)
            ->where('status', true);
    }

    // New Relationships for Rates
    public function rates()
    {
        return $this->hasMany(NearbyBusinessRate::class, 'business_id')->orderBy('sort_order');
    }

    public function activeRates()
    {
        return $this->hasMany(NearbyBusinessRate::class, 'business_id')->where('status', true);
    }

    // New Relationships for Tariffs
    public function tariffs()
    {
        return $this->hasMany(NearbyBusinessTariff::class, 'business_id');
    }

    public function activeTariffs()
    {
        $now = now()->startOfDay();
        
        return $this->hasMany(NearbyBusinessTariff::class, 'business_id')
            ->where('status', true)
            ->where(function($q) use ($now) {
                $q->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', $now);
            })
            ->where(function($q) use ($now) {
                $q->whereNull('valid_to')
                  ->orWhere('valid_to', '>=', $now);
            });
    }

    // New Relationships for Hours
    public function businessHours()
    {
        return $this->hasMany(NearbyBusinessHour::class, 'business_id')->orderBy('day_of_week');
    }

    public function specialHours()
    {
        return $this->hasMany(NearbyBusinessSpecialHour::class, 'business_id')->orderBy('date');
    }

    public function todaysHours()
    {
        $today = now()->dayOfWeek;
        
        return $this->hasOne(NearbyBusinessHour::class, 'business_id')
            ->where('day_of_week', $today);
    }

    // Scopes
    public function scopePendingApproval($query)
    {
        return $query->where('status', 0)
                     ->where('rejected', 0)
                     ->where('created_by_type', 'user');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 1);
    }

    public function scopeRejected($query)
    {
        return $query->where('rejected', 1);
    }

    public function scopeActive($query)
    {
        return $query->where('active_status', 1);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeBySubcategory($query, $subcategoryId)
    {
        return $query->where('subcategory_id', $subcategoryId);
    }

    public function scopeInNeighborhood($query, $neighborhoodId)
    {
        return $query->where('neighborhood_id', $neighborhoodId);
    }

    public function scopeInNearbyNeighborhoods($query, $userId)
    {
        $user = User::find($userId);
        if (!$user) {
            return $query;
        }
        
        $nearbyIds = $user->nearbyNeighborhoods()
            ->where('status', 1)
            ->pluck('neighborhood_id')
            ->toArray();
        
        $nearbyIds[] = $user->neighborhood_id;
        
        return $query->whereIn('neighborhood_id', array_filter($nearbyIds));
    }

    public function scopeCreatedByAdmin($query)
    {
        return $query->where('created_by_type', 'admin');
    }

    public function scopeCreatedByUser($query)
    {
        return $query->where('created_by_type', 'user');
    }

    public function scopeWithCompleteDocuments($query)
    {
        return $query->whereHas('documents', function($q) {
            $q->whereIn('document_type', function($sub) {
                $sub->select('slug')
                    ->from('nearby_document_types')
                    ->where('is_mandatory', true);
            });
        }, '=', function($q) {
            $q->selectRaw('count(*)')
                ->from('nearby_document_types')
                ->where('is_mandatory', true);
        });
    }

    public function scopeNearby($query, $lat, $lng, $radius = 10)
    {
        $haversine = "(6371 * acos(cos(radians($lat)) 
                     * cos(radians(latitude)) 
                     * cos(radians(longitude) - radians($lng)) 
                     + sin(radians($lat)) 
                     * sin(radians(latitude))))";

        return $query->select('*')
            ->selectRaw("{$haversine} AS distance")
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->having('distance', '<=', $radius)
            ->orderBy('distance');
    }

    public function scopeOpenNow($query)
    {
        $today = now()->dayOfWeek;
        $currentTime = now()->format('H:i:s');
        
        return $query->whereHas('businessHours', function($q) use ($today, $currentTime) {
            $q->where('day_of_week', $today)
              ->where('is_closed', false)
              ->where('open_time', '<=', $currentTime)
              ->where('close_time', '>=', $currentTime);
        });
    }

    // Attributes
    public function getAverageRatingAttribute()
    {
        return $this->ratings()->avg('rating_value') ?? 0;
    }

    public function getReviewsCountAttribute()
    {
        return $this->reviews()->count();
    }

    public function getIsApprovedAttribute()
    {
        return $this->status == 1 && $this->rejected == 0;
    }

    public function getApprovalStatusAttribute()
    {
        if ($this->status == 1) {
            return 'approved';
        } elseif ($this->rejected == 1) {
            return 'rejected';
        } else {
            return 'pending';
        }
    }

    public function getFeaturedImageUrlAttribute()
    {
        return $this->featured_image ? asset('storage/' . $this->featured_image) : null;
    }

    public function getGalleryImagesUrlsAttribute()
    {
        return $this->galleryImages->map(function($image) {
            return asset('storage/' . $image->image_path);
        });
    }

    public function getDocumentsCompletionAttribute()
    {
        $mandatoryTypes = NearbyDocumentType::where('is_mandatory', true)->count();
        if ($mandatoryTypes == 0) return 100;
        
        $mandatorySlugs = NearbyDocumentType::where('is_mandatory', true)->pluck('slug');
        $uploadedMandatory = $this->documents->whereIn('document_type', $mandatorySlugs)->count();
        
        return round(($uploadedMandatory / $mandatoryTypes) * 100);
    }

    public function getIsOpenNowAttribute()
    {
        $today = now()->dayOfWeek;
        $currentTime = now()->format('H:i:s');
        
        $hours = $this->businessHours->where('day_of_week', $today)->first();
        
        if (!$hours || $hours->is_closed) {
            return false;
        }
        
        if ($hours->is_24_hours) {
            return true;
        }
        
        return $currentTime >= $hours->open_time && $currentTime <= $hours->close_time;
    }

    public function getTodayHoursAttribute()
    {
        $today = now()->dayOfWeek;
        return $this->businessHours->where('day_of_week', $today)->first();
    }
}