<?php

use App\Auth\Http\Middleware\EnsureUserOfTenant;
use App\Support\Api\ApiExceptionRenderer;
use App\Tenancy\Http\Middleware\IdentifyTenant;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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
        // Every route under /api/tenants/{tenant}: the database of the tenant, a token, and a user of that tenant.
        $middleware->group('tenant.api', ['api', IdentifyTenant::class, 'auth:api', EnsureUserOfTenant::class]);
        // Before the models of the route are read, so a user of another tenant does not learn which ones exist.
        $middleware->appendToPriorityList(AuthenticatesRequests::class, EnsureUserOfTenant::class);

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
