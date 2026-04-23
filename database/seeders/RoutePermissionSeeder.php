<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Models\Permission;
use App\Models\SubPermission;
class RoutePermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Route::getRoutes() as $route) {
            $routeName = $route->getName();

            if (!$routeName) continue;

            // Split kar ke module aur sub_permission nikal lo
            $parts = explode('.', $routeName);

            if (count($parts) < 2) continue;

            $moduleSlug = $parts[0];
            $subPermissionSlug = implode('.', array_slice($parts, 1)); // sub_permission can be multiple parts

            // Insert into permissions table
            $permission = Permission::firstOrCreate(
                ['module_name' => $moduleSlug],
                ['slug' => $moduleSlug] // optional
            );

            // Insert into sub_permissions table
            SubPermission::firstOrCreate(
                [
                    'slug' => $subPermissionSlug,
                    'permission_id' => $permission->id
                ],
                [
                    'name' => ucwords(str_replace(['.', '_'], ' ', $subPermissionSlug))
                ]
            );
        }
    }
}
