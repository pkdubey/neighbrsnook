<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class MarketplaceCategory extends Model
{
    
    protected $table = 'marketplace_categories';

    protected $fillable = ['name', 'image', 'status', 'description', 'created_by'];

    public function products()
    {
        return $this->hasMany(MarketplaceProduct::class, 'cat_id');
    }
}
