<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class BusinessRating extends Model
{
    use HidesDeactivatedUserData;
    

    protected $fillable = [
        'business_id', 'user_id', 'neighborhood_id', 'rating_value', 'created_at', 'updated_at'
    ];

    // 🔁 Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }

    protected $casts = [
        'status' => 'boolean'
    ];
}
