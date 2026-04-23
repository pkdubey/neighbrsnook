<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UserProfession extends Pivot
{
    protected $table = 'user_profession';
}
