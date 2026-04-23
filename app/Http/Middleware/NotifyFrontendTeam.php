<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NotifyFrontendTeam
{
    public function handle(Request $request, Closure $next)
    {
        return response()->json([
            'status' => false,
            'code' => 404,
            'message' => 'Hello Frontend Team, please change your base URL to https://neighbrsnook.com '
        ], 200);
    }
}
