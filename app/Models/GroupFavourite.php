<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class GroupFavourite extends Model
{
    use HidesDeactivatedUserData;
    protected $table = "group_favourites";
    protected $fillable = [
        'group_id',
        'user_id',
    ];

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
