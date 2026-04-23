<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DisableCsrf
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Disable CSRF protection for this request
        if ($request->isMethod('post')) {
            // Bypass CSRF token validation
            $request->headers->set('X-CSRF-TOKEN', csrf_token()); // Ensure token is set
        }

        return $next($request);
    }
}
