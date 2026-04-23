<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class BusinessReview extends Model
{
    use HidesDeactivatedUserData;
    protected $fillable = [
        'business_id', 'user_id', 'review', 'review_date', 'status', 'neighborhood_id'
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
