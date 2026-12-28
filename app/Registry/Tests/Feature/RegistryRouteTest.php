<?php

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;

/**
 * The routes of the registry that do not declare a permission.
 *
 * @return list<string>
 */
function registryRoutesWithoutPermission(): array
{
    return array_values(collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RegisteredRoute $route): bool => str_starts_with($route->uri(), 'api/tenants/{tenant}/registry/'))
        ->reject(fn (RegisteredRoute $route): bool => collect($route->gatherMiddleware())
            ->contains(fn (mixed $middleware): bool => is_string($middleware) && str_starts_with($middleware, 'can:')))
        ->map(fn (RegisteredRoute $route): string => $route->uri())
        ->all());
}

it('declares a permission in every route of the registry', function () {
    expect(registryRoutesWithoutPermission())->toBe([]);
});

it('finds a route of the registry without a permission', function () {
    Route::get('api/tenants/{tenant}/registry/open', fn (): string => 'open')->middleware('tenant.api');

    expect(registryRoutesWithoutPermission())->toBe(['api/tenants/{tenant}/registry/open']);
});
