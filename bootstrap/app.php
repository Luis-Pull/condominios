<?php

use App\Support\Api\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only a tenant has a login page. In the API, and outside a tenant, a guest gets a 401.
        $middleware->redirectGuestsTo(fn (Request $request): ?string => tenant() !== null && ! $request->is('api/*')
            ? route('tenants.login', ['tenant' => tenant('id')])
            : null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render((new ApiExceptionRenderer)->render(...));
    })->create();
