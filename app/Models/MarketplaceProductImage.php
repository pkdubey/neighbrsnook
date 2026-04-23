<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class MarketplaceProductImage extends Model
{

    protected $table = 'marketplace_product_images';

    protected $fillable = ['product_id', 'image_path', 'type'];

    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }
}
