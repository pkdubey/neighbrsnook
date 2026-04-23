<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'api.key' => \App\Http\Middleware\ApiKeyMiddleware::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'check.verified' => \App\Http\Middleware\CheckUserVerified::class,
            'VerifyCsrfToken' => \App\Http\Middleware\VerifyCsrfToken::class,
            'null.to.empty' => \App\Http\Middleware\ConvertNullToEmptyInResponse::class,
            'check.admin.permission' => \App\Http\Middleware\CheckAdminPermission::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            '/whatsapp-webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, $request) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only logged-in users are allowed to access this route.'
            ], 401);
        });
    })
    ->create();


    $aliases = require __DIR__ . '/aliases.php';

foreach ($aliases as $alias => $class) {
    class_alias($class, $alias);
}
