<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Referral extends Model
{
    use HasFactory;

    protected $fillable = [
        'referrer_user_id',
        'referred_user_id',
        'referral_code',
        'referred_name',
        'referred_phone',
        'referred_email',
        'neighbourhood_id',
        'remarks',
        'status',
        'referred_at',
        'completed_at',
        'rejected_at',
        'expired_at',
        'rejection_reason',
    ];

    protected $casts = [
        'referred_at' => 'datetime',
        'completed_at' => 'datetime',
        'rejected_at' => 'datetime',
        'expired_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Generate referral code
            if (!$model->referral_code) {
                $model->referral_code = self::generateUniqueReferralCode();
            }
            
            // Set default referred_at timestamp
            if (!$model->referred_at) {
                $model->referred_at = now();
            }
            
            // Set default status
            if (!$model->status) {
                $model->status = 'pending';
            }
        });
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = 'REF' . strtoupper(Str::random(2)) . rand(100000, 999999) . strtoupper(Str::random(3));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    public function referrerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_user_id', 'id');
    }

    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id', 'id');
    }

    public function neighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class, 'neighbourhood_id', 'id');
    }

    public function markAsCompleted(int $referredUserId): bool
    {
        return $this->update([
            'referred_user_id' => $referredUserId,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function markAsRejected(string $reason = null): bool
    {
        return $this->update([
            'status' => 'rejected',
            'rejected_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    public function markAsExpired(): bool
    {
        return $this->update([
            'status' => 'expired',
            'expired_at' => now(),
        ]);
    }

    public function isValid(): bool
    {
        return $this->status === 'pending' 
            && is_null($this->referred_user_id) 
            && is_null($this->expired_at);
    }

    /**
     * ✅ FIXED: Check if referral code has already been used
     */
    public function isUsed(): bool
    {
        return $this->status === 'completed' && !is_null($this->referred_user_id);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('referrer_user_id', $userId);
    }
}
