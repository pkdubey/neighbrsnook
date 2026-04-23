<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_name',
        'label_name'
    ];

    // One Permission belongs to many Roles
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permissions');
    }

    // One Permission belongs to many RolePermissions
    public function rolePermissions()
    {
        return $this->hasMany(RolePermission::class);
    }

  
}
