<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubPermission extends Model
{
    protected $fillable = ['permission_id', 'name', 'slug'];

    public function permission()
    {
        return $this->belongsTo(Permission::class);
    }
}
