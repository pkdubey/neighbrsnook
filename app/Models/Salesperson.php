<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Salesperson extends Model
{
    protected $table = 'salespersons';
    protected $fillable = ['user_id'];

    public function user()
    {
        return $this->belongsTo(TblRegister::class, 'user_id');
    }
    public function referralsMade()
    {
        return $this->hasMany(Referral::class, 'referrer_user_id', 'user_id');
    }
}
