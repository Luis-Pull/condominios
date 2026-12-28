<?php

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\call;
use function Pest\Laravel\getJson;

/**
 * @return TestResponse<Response>
 */
function preflight(string $path, string $origin): TestResponse
{
    return call('OPTIONS', $path, server: ['HTTP_ORIGIN' => $origin, 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST']);
}

it('lets only the origins of the portal call the API and the endpoint of the tokens', function (string $path) {
    config(['cors.allowed_origins' => ['https://portal.test', 'https://admin.portal.test']]);

    preflight($path, 'https://portal.test')->assertHeader('Access-Control-Allow-Origin', 'https://portal.test');
    preflight($path, 'https://other.test')->assertHeaderMissing('Access-Control-Allow-Origin');
})->with([
    'the API'                    => '/api/tenants/acme',
    'the endpoint of the tokens' => '/tenants/acme/oauth/token',
]);

it('lets no other site read the login page', function () {
    config(['cors.allowed_origins' => ['https://portal.test']]);

    preflight('/tenants/acme/login', 'https://portal.test')->assertHeaderMissing('Access-Control-Allow-Origin');
});

it('allows no origin while the environment names none', function () {
    expect(config('cors.allowed_origins'))->toBe([]);

    getJson('/api/health', ['Origin' => 'https://portal.test'])
        ->assertOk()
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});
