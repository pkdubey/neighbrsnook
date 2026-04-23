<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;

class Neighborhood extends Model
{
    use HasFactory, ConvertsNullToEmpty;

    protected $fillable = [
        'name',
        'description',
        'cover_image',
        'latitude',
        'longitude',
        'geo_address',
        'area',
        'city_id',
        'state_id',
        'country_id',
        'pincode',
        'primary_radius',
        'secondary_radius',
        'status',
		'created_by',
		'updated_by'
    ];

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function nearbyNeighborhoods()
    {
        return $this->hasMany(NearbyNeighborhood::class);
    }

    public function defaultNearbyNeighborhoods()
    {
        return $this->hasMany(DefaultNearbyNeighborhood::class, 'neighborhood_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
	
	public function verifiedUsers()
	{
		return $this->hasMany(User::class)->where('verified', 1);
	}

    public function businesses()
    {
        return $this->hasMany(Business::class);
    }

    public function businessRatings()
    {
        return $this->hasMany(BusinessRating::class);
    }

    public function directories()
    {
        return $this->belongsToMany(Directory::class, 'directory_neighborhood', 'neighborhood_id', 'directory_id')
            ->withTimestamps();
    }

    public function sponsorPosts()
    {
        return $this->hasMany(SponsorPost::class, 'neighborhood_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }


    public function posts()
    {
        return $this->hasMany(Post::class);
    }


    public function groups()
    {
        return $this->hasMany(Group::class);
    }


    public function polls()
    {
        return $this->hasMany(Poll::class);
    }
    public function events()
    {
        return $this->hasMany(Event::class);
    }
	public function creator()
	{
		return $this->belongsTo(Admin::class, 'created_by', 'id');
	}

	public function updater()
	{
		return $this->belongsTo(Admin::class, 'updated_by', 'id');
	}

    protected $casts = [
        'status' => 'boolean'
    ];
}
