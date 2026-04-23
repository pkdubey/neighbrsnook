<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class FirebaseData extends Model
{
    use HasFactory;

    protected $table = "firebase_data";

    protected  $fillable = [
        "user_id",
        "status",
        "module",
        'transaction_id',
        'type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }


}
