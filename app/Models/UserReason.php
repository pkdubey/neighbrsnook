<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UserReason extends Pivot
{
    protected $table = 'user_reason';
}
