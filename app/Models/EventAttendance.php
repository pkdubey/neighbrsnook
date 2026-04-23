<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;

Class EventAttendance extends Model{
    use HidesDeactivatedUserData;
     protected $fillable = [
        'event_join_id',
        'is_attended'
     ];

     protected $casts = [
        'is_attended' => 'boolean'
     ];

     public function eventJoin(){
        return $this->belcongsTo(EventJoin::class);
     }
}