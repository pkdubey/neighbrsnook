<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SponsorPost extends Model
{
    protected $fillable = [
        'user_id',
        'caption',
        'start_date',
        'end_date',
        'company_name',
        'url',
        'description',
        'external_link',
        'logo_image',
        'cover_image',
        'created_by',
        'status',
        'playstore_url',
        'pincode',
        'email',
        'location',
        'phone',
        'sales_team',
        'service_type',
        'prof_positions',
        'click_limit'
    ];

    public function neighborhoods()
    {
        return $this->belongsToMany(Neighborhood::class, 'sponsor_post_neighborhood')
            ->using(\App\Models\SponsorPostNeighborhood::class);
    }

    public function cities()
    {
        return $this->belongsToMany(City::class, 'sponsor_post_city')
            ->using(\App\Models\SponsorPostCity::class);
    }

    public function states()
    {
        return $this->belongsToMany(State::class, 'sponsor_post_state')
            ->using(\App\Models\SponsorPostState::class);
    }

    public function countries()
    {
        return $this->belongsToMany(Country::class, 'sponsor_post_country')
            ->using(\App\Models\SponsorPostCountry::class);
    }
    public function clicks()
    {
        return $this->hasMany(SponsorPostClick::class);
    }

    public function views()
    {
        return $this->hasMany(SponsorPostView::class);
    }
}
