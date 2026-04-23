<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class MarketplaceWishlist extends Model
{
    use HidesDeactivatedUserData;
    protected $table = 'marketplace_wishlist';

    protected $fillable = ['user_id', 'product_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }
}
