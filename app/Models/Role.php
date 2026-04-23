<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
    ];

    // One Role has many Admins
    public function admins()
    {
        return $this->hasMany(Admin::class);
    }

    // One Role has many Permissions (many-to-many)
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function getModuleNamesAttribute()
    {
        return $this->permissions->pluck('module_name');
    }
}
