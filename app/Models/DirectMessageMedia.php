<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DirectMessageMedia extends Model
{
    protected $fillable = [
        'message_id',
        'file_path',
        'file_type',
        'file_name',
        'file_size'
    ];

    public function message()
    {
        return $this->belongsTo(DirectMessage::class, 'message_id', 'id');
    }

    public function isImage()
    {
        return $this->file_type === 'image';
    }

    public function isVideo()
    {
        return $this->file_type === 'video';
    }
}
