<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class Welcome extends Model
{
    use HidesDeactivatedUserData;
    protected $fillable = [
        'user_id',
        'welcome_msg',
        'welcome_img',
        'created_on',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function actions()
    {
        return $this->hasMany(WelcomeAction::class);
    }
}
