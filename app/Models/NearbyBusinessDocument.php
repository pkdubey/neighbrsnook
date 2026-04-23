<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessDocument extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_documents';

    protected $fillable = [
        'business_id',
        'document_name',
        'document_description',
        'document_type',
        'document_number',
        'expiry_date',
        'document_file',
        'is_mandatory',
        'upload_order',
        'document_size',
        'document_mime_type',
        'uploaded_by_type',
        'uploaded_by_id',
        'notes',
        'verified',
        'verified_at',
        'verified_by'
    ];

    protected $casts = [
        'verified' => 'boolean',
        'is_mandatory' => 'boolean',
        'verified_at' => 'datetime',
        'expiry_date' => 'date',
        'document_size' => 'integer',
        'upload_order' => 'integer'
    ];

    protected $appends = [
        'document_url',
        'is_expired',
        'days_until_expiry',
        'file_size_formatted'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function verifier()
    {
        return $this->belongsTo(Admin::class, 'verified_by');
    }

    public function uploader()
    {
        if ($this->uploaded_by_type === 'admin') {
            return $this->belongsTo(Admin::class, 'uploaded_by_id');
        }
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function documentType()
    {
        return $this->belongsTo(NearbyDocumentType::class, 'document_type', 'slug');
    }

    // Accessors
    public function getDocumentUrlAttribute()
    {
        return $this->document_file ? asset('storage/' . $this->document_file) : null;
    }

    public function getIsExpiredAttribute()
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    public function getDaysUntilExpiryAttribute()
    {
        if (!$this->expiry_date) {
            return null;
        }
        
        if ($this->is_expired) {
            return 0;
        }
        
        return now()->diffInDays($this->expiry_date, false);
    }

    public function getFileSizeFormattedAttribute()
    {
        if (!$this->document_size) {
            return null;
        }
        
        $bytes = $this->document_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    // Scopes
    public function scopeVerified($query)
    {
        return $query->where('verified', true);
    }

    public function scopeUnverified($query)
    {
        return $query->where('verified', false);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('document_type', $type);
    }

    public function scopeExpiringSoon($query, $days = 30)
    {
        return $query->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', now())
            ->where('expiry_date', '<=', now()->addDays($days));
    }

    public function scopeExpired($query)
    {
        return $query->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now());
    }

    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    public function scopeUploadedByAdmin($query)
    {
        return $query->where('uploaded_by_type', 'admin');
    }

    public function scopeUploadedByUser($query)
    {
        return $query->where('uploaded_by_type', 'user');
    }
}