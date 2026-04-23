<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class Interest extends Model
{
    use HasFactory;

    protected $fillable = [
        'interest_name',
        'status',
        'admin_id'
    ];

    public function users()
    {
        // Note: Using the pivot table name as created in your migration.
        return $this->belongsToMany(User::class, 'user_intrest');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
