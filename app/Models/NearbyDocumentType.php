<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyDocumentType extends Model
{
    use HasFactory;

    protected $table = 'nearby_document_types';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_mandatory',
        'max_files',
        'allowed_file_types',
        'max_file_size',
        'sort_order',
        'status'
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'status' => 'boolean',
        'max_files' => 'integer',
        'max_file_size' => 'integer',
        'sort_order' => 'integer'
    ];

    protected $appends = [
        'allowed_file_types_array',
        'max_file_size_in_mb'
    ];

    public function documents()
    {
        return $this->hasMany(NearbyBusinessDocument::class, 'document_type', 'slug');
    }

    public function businesses()
    {
        return $this->belongsToMany(NearbyBusiness::class, 'nearby_business_documents', 'document_type', 'business_id', 'slug', 'id')
            ->withPivot(['document_file', 'document_number', 'expiry_date', 'verified', 'verified_at', 'verified_by']);
    }

    public function getAllowedFileTypesArrayAttribute()
    {
        return explode(',', $this->allowed_file_types);
    }

    public function getMaxFileSizeInMbAttribute()
    {
        return round($this->max_file_size / 1024, 2) . ' MB';
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    public function scopeOptional($query)
    {
        return $query->where('is_mandatory', false);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}