<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
class EventJoin extends Model
{
    use HidesDeactivatedUserData;
    protected $fillable = ['event_id', 'user_id', 'group_id'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function attender(){
       return $this->hasOne(EventAttendance::class, 'event_join_id', 'id');
    }
}
