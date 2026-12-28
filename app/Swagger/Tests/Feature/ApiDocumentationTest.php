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

it('documents the token that every route of a tenant requires', function () {
    $documentation = getJson('/api/docs')->assertOk()
        ->assertJsonCount(1, 'components.securitySchemes')
        ->assertJsonPath('components.responses.Unauthenticated.content.application/json.schema.$ref', '#/components/schemas/ErrorResponse')
        ->assertJsonPath('components.responses.UserOfAnotherTenant.content.application/json.schema.$ref', '#/components/schemas/ErrorResponse')
        ->assertJsonPath('components.responses.Forbidden.content.application/json.schema.$ref', '#/components/schemas/ErrorResponse')
        ->assertJsonMissingPath('paths./api/health.get.security');

    $undocumented = collect($documentation->collect('paths'))
        ->filter(fn (mixed $operations, string $path): bool => str_starts_with($path, '/api/tenants/{tenant}'))
        ->flatMap(fn (mixed $operations, string $path): array => array_map(fn (string $method): string => "{$path}.{$method}", array_keys((array) $operations)))
        ->reject(fn (string $endpoint): bool => $documentation->json("paths.{$endpoint}.security") === [['oauth2' => []]]
            && $documentation->json("paths.{$endpoint}.responses.401.\$ref") === '#/components/responses/Unauthenticated'
            && in_array($documentation->json("paths.{$endpoint}.responses.403.\$ref"), [
                '#/components/responses/UserOfAnotherTenant',
                '#/components/responses/Forbidden',
            ], true))
        ->values()
        ->all();

    expect($undocumented)->toBe([]);
});

it('renders the page of the documentation', function () {
    get('/api/documentation')
        ->assertOk()
        ->assertSee('api/docs');
});

it('offers no login in the page while its client is not configured', function () {
    get('/api/documentation?tenant=acme')
        ->assertOk()
        ->assertViewIs('l5-swagger::index');
});

it('logs in to the tenant that the page receives, with its client and PKCE', function () {
    config(['passport.documentation.client_id' => '5d0c1f0a-3b1e-4a57-8f5e-6f2f0f6d7c22']);

    get('/api/documentation?tenant=acme')
        ->assertOk()
        ->assertViewHas('tenant', 'acme')
        ->assertViewHas('oauthUrls', [
            'authorizationUrl' => url('/tenants/acme/oauth/authorize'),
            'tokenUrl'         => url('/tenants/acme/oauth/token'),
            'refreshUrl'       => url('/tenants/acme/oauth/token'),
        ])
        ->assertSee('initOAuth({ clientId: "5d0c1f0a-3b1e-4a57-8f5e-6f2f0f6d7c22", usePkceWithAuthorizationCodeGrant: true })', false)
        ->assertSee('oauth2RedirectUrl: ' . json_encode(url('/api/oauth2-callback')), false);
});

it('asks for the tenant when the page receives none that can exist', function (string $query) {
    config(['passport.documentation.client_id' => '5d0c1f0a-3b1e-4a57-8f5e-6f2f0f6d7c22']);

    get('/api/documentation' . $query)
        ->assertOk()
        ->assertViewHas('tenant', null)
        ->assertViewHas('oauthUrls', null)
        ->assertDontSee('<img', false);
})->with([
    'none'      => [''],
    'a list'    => ['?tenant[]=acme'],
    'not an id' => ['?tenant=' . urlencode('"><img src=x>')],
]);

it('returns from the login to a page that has its script inside', function () {
    get('/api/oauth2-callback')
        ->assertOk()
        ->assertSee('swaggerUIRedirectOauth2', false)
        ->assertDontSee('src="oauth2-redirect.js"', false);
});
