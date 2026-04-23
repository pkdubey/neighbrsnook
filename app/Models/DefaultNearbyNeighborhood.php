<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DefaultNearbyNeighborhood extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'neighborhood_id',           
        'default_nearby_neighborhood_id'  
    ];


    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id');
    }

    public function defaultNearby()
    {
        return $this->belongsTo(Neighborhood::class, 'default_nearby_neighborhood_id');
    }

    
    public function nearbyUsers()
    {
        return $this->hasManyThrough(
            User::class,
            Neighborhood::class,
            'id',
            'neighborhood_id',
            'default_nearby_neighborhood_id', 
            'id' 
        );
    }


    public function getNearbyMemberCountAttribute()
    {
        return $this->nearbyUsers()->count();
    }


    public function nearbyVerifiedUsers()
    {
        return $this->nearbyUsers()->where('verified', 1);
    }

    public function nearbyUnverifiedUsers()
    {
        return $this->nearbyUsers()->where('unverified', 1);
    }
}
