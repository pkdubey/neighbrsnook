<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserConversation extends Model
{
    protected $fillable = [
        'user_id',
        'admin_id',
        'message',
        'type',
        'attachments'
    ];

    protected $casts = [
        'attachments' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected $appends = ['formatted_created_at'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function getFormattedCreatedAtAttribute()
    {
        return $this->created_at->format('d M Y, h:i A');
    }

    // Scope for latest conversations
    public function scopeLatestPerUser($query)
    {
        return $query->whereIn('id', function($sub) {
            $sub->selectRaw('MAX(id)')
                ->from('member_conversations')
                ->groupBy('user_id');
        });
    }
}