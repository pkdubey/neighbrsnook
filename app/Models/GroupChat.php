<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\HidesDeactivatedUserData;
class GroupChat extends Model
{
    use HasFactory, HidesDeactivatedUserData;

    protected $fillable = [
        'group_id',
        'user_id',
        'message',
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
