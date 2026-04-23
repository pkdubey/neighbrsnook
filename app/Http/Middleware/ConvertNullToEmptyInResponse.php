<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;

class ConvertNullToEmptyInResponse
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);

            array_walk_recursive($data, function (&$value) {
                if (is_null($value)) {
                    $value = "";
                }
            });

            $response->setData($data);
        }

        return $response;
    }
}
