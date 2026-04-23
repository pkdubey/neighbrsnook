<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasFactory;

    protected $table = 'announcement';

    protected $fillable = [
        'title',
        'links',
        'message',
        'cover_img',
        'status',
        'start_date',
        'end_date',
        'created_by',
        'updated_by'
    ];

    public function neighborhoods()
    {
        return $this->belongsToMany(Neighborhood::class, 'announcement_neighborhood', 'announcement_id', 'neighbourhood_id')
            ->using(\App\Models\AnnouncementNeighborhood::class)
            ->withTimestamps();
    }

    public function cities()
    {
        return $this->belongsToMany(City::class, 'announcement_city')
            ->using(\App\Models\AnnouncementCity::class)
            ->withTimestamps();
    }

    public function states()
    {
        return $this->belongsToMany(State::class, 'announcement_state')
            ->using(\App\Models\AnnouncementState::class)
            ->withTimestamps();
    }

    public function countries()
    {
        return $this->belongsToMany(Country::class, 'announcement_country')
            ->using(\App\Models\AnnouncementCountry::class)
            ->withTimestamps();
    }


    public function createdBy()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }
}
