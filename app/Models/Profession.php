<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profession extends Model
{
    use HasFactory;

    protected $fillable = [
        'profession_name',
        'status',
        'admin_id'
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_profession');
    }

    public function admin(){
        return $this->belongsTo(Admin::class);
    }
}
