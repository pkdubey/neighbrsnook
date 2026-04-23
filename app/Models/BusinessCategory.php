<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class BusinessCategory extends Model
{
    
    protected $fillable = [
        'title', 'status', 'is_deleted', 'created_by', 'module'
    ];

    
     protected $casts = [
        'status' => 'boolean',
        'is_deleted' => 'boolean',
    ];

    // 🔁 Relationships
    public function businesses()
    {
        return $this->hasMany(Business::class, 'category_id');
    }
}
