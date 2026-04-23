<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class CheckUserStatus
{
    public function handle($request, Closure $next)
    {

        if ($request->is('api/contact-us')) {
            return $next($request);
        }
        $user = auth()->user();

        if (!$user) {
            return $next($request);
        }

        if ($user->restricted == 1) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'restiction' => true,
                'message' => 'Your account is restricted. Please contact support.',

            ], 200);
        }
        return $next($request);
    }
}
