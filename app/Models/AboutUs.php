<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AboutUs extends Model
{
    use HasFactory;

    protected $table = 'about_us';

    protected $fillable = [
        'content',
        'status',
        'created_by',
    ];

    // Relationship: AboutUs created by User
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
