<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = auth('admin')->user();
        $routeName = $request->route()->getName();

        if (!$admin || !$admin->role || !$routeName) {
            abort(403, 'Unauthorized');
        }

        $hasAccess = $admin->role->permissions->contains('module_name', $routeName);
        if (!$hasAccess) {
            return response()->view('admin.unauthorized');
        }

        return $next($request);
    }
}
