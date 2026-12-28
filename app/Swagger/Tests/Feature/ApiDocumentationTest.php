<?php

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    config([
        'l5-swagger.defaults.generate_always' => true,
        'l5-swagger.defaults.paths.docs'      => storage_path('framework/testing/api-docs'),
    ]);
});

it('generates the documentation with the name of the application as its title', function () {
    getJson('/api/docs')
        ->assertOk()
        ->assertJsonPath('info.title', config('app.name'));
});

it('documents the health endpoint', function () {
    getJson('/api/docs')
        ->assertOk()
        ->assertJsonPath('paths./api/health.get.responses.200.description', 'The application answers requests')
        ->assertJsonPath('paths./api/health.get.responses.200.content.application/json.schema.allOf.0.$ref', '#/components/schemas/ApiResponse')
        ->assertJsonPath('components.schemas.ApiResponse.required', ['success', 'message', 'data', 'errors']);
});

it('documents how the portal gets a token', function () {
    getJson('/api/docs')
        ->assertOk()
        ->assertJsonPath('components.securitySchemes.oauth2.type', 'oauth2')
        ->assertJsonPath('components.securitySchemes.oauth2.flows.authorizationCode.tokenUrl', '/tenants/{tenant}/oauth/token');
});

it('documents every api route of every module', function () {
    $documentation = getJson('/api/docs')->assertOk();

    $undocumented = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RegisteredRoute $route): bool => str_starts_with($route->uri(), 'api/'))
        ->reject(fn (RegisteredRoute $route): bool => str_starts_with((string) $route->getName(), 'l5-swagger.'))
        ->flatMap(fn (RegisteredRoute $route): array => array_map(
            fn (string $method): string => $method . ' /' . $route->uri(),
            array_diff($route->methods(), ['HEAD']),
        ))
        ->reject(function (string $endpoint) use ($documentation): bool {
            [$method, $path] = explode(' ', $endpoint, 2);

            return $documentation->json('paths.' . $path . '.' . strtolower($method)) !== null;
        })
        ->values()
        ->all();

    expect($undocumented)->toBe([]);
});

it('renders the page of the documentation', function () {
    get('/api/documentation')
        ->assertOk()
        ->assertSee('api/docs');
});
