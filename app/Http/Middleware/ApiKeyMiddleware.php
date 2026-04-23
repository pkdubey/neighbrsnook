<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class ApiKeyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        if (auth('api')->check()) {
            return $next($request);
        }

        $apiKey = trim($request->header('x-api-key'));
        $env_apiKey = "0c7c034f-2527-4ed8-af37-95f8f6a02428";
        $env_apiKey = trim($env_apiKey);
        Log::info('Received API Key:', ['key' => $apiKey]);
        Log::info('Env API Key:', ['key' => "0c7c034f-2527-4ed8-af37-95f8f6a02428"]);


        if (!$apiKey || $apiKey !== $env_apiKey) {
            return response()->json(['error' => 'Unauthorized. Invalid API Key'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
