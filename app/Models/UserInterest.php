<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UserInterest extends Pivot
{
    protected $table = 'user_intrest';
}
