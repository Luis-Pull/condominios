<?php

use App\Auth\Models\User;
use App\Tenancy\Http\Middleware\IdentifyTenant;
use App\Tenancy\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withToken;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

const PORTAL_CLIENT = '0b9f3f0e-6f0c-4c53-9d0f-3a1f5c0f8a11';
const PORTAL_CALLBACK = 'https://portal.test/callback';
const CODE_VERIFIER = 'a-code-verifier-of-the-portal-with-43-characters-or-more';

beforeEach(function () {
    config(['passport.portal' => ['client_id' => PORTAL_CLIENT, 'redirect_uris' => [PORTAL_CALLBACK]]]);

    // Ana and Ben have the id 1, each one in the database of their tenant.
    foreach (['acme' => 'ana@example.com', 'globex' => 'ben@example.com'] as $id => $email) {
        Tenant::factory()->create(['id' => $id])->run(fn () => User::factory()->create(['email' => $email]));
    }

    Route::middleware('tenant.api')
        ->get('api/tenants/{tenant}/test-user', fn (Request $request): array => ['email' => $request->user()?->email]);
});

/**
 * Forget what a new PHP process does not have: the guards, the controllers with their guard, and the clients
 * that Passport remembers. One application answers every request of a test.
 */
function startNewProcess(): void
{
    Auth::forgetGuards();
    Once::flush();

    foreach (Route::getRoutes()->getRoutes() as $route) {
        $route->flushController();
    }
}

/**
 * @param  array<string, string|null>  $parameters
 */
function authorizeUrl(string $tenant, array $parameters = []): string
{
    $query = array_filter([
        'client_id'             => PORTAL_CLIENT,
        'redirect_uri'          => PORTAL_CALLBACK,
        'response_type'         => 'code',
        'state'                 => 'state-of-the-portal',
        'code_challenge'        => strtr(rtrim(base64_encode(hash('sha256', CODE_VERIFIER, true)), '='), '+/', '-_'),
        'code_challenge_method' => 'S256',
        ...$parameters,
    ]);

    // Laravel sorts the parameters of the URL to which it returns after the login.
    ksort($query);

    return "/tenants/{$tenant}/oauth/authorize?" . http_build_query($query);
}

/**
 * @return TestResponse<Response>
 */
function logIn(string $tenant, string $email): TestResponse
{
    startNewProcess();

    return post("/tenants/{$tenant}/login", ['email' => $email, 'password' => 'password']);
}

/**
 * Log in as a browser does, and return the code with which it goes back to the portal.
 */
function codeFor(string $tenant, string $email): string
{
    startNewProcess();
    get(authorizeUrl($tenant))->assertRedirect("/tenants/{$tenant}/login");
    logIn($tenant, $email)->assertRedirect(authorizeUrl($tenant));

    startNewProcess();
    $location = (string) get(authorizeUrl($tenant))->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    /** @var array{code: string, state: string} $query */
    expect($location)->toStartWith(PORTAL_CALLBACK . '?')
        ->and($query['state'])->toBe('state-of-the-portal');

    return $query['code'];
}

/**
 * @param  array<mixed>  $parameters
 * @return TestResponse<Response>
 */
function requestToken(string $tenant, array $parameters): TestResponse
{
    startNewProcess();

    return post("/tenants/{$tenant}/oauth/token", ['client_id' => PORTAL_CLIENT, ...$parameters]);
}

/**
 * @param  array<string, string>  $parameters
 * @return TestResponse<Response>
 */
function exchangeCode(string $tenant, string $code, array $parameters = []): TestResponse
{
    return requestToken($tenant, [
        'grant_type'    => 'authorization_code',
        'redirect_uri'  => PORTAL_CALLBACK,
        'code_verifier' => CODE_VERIFIER,
        'code'          => $code,
        ...$parameters,
    ]);
}

/**
 * @param  TestResponse<Response>  $response
 * @return array{token_type: string, expires_in: int, access_token: string, refresh_token: string}
 */
function tokensOf(TestResponse $response): array
{
    /** @var array{token_type: string, expires_in: int, access_token: string, refresh_token: string} */
    return $response->assertOk()
        ->assertJsonStructure(['token_type', 'expires_in', 'access_token', 'refresh_token'])
        ->json();
}

/**
 * @return TestResponse<Response>
 */
function requestUser(string $tenant, string $token): TestResponse
{
    startNewProcess();

    return withToken($token)->getJson("/api/tenants/{$tenant}/test-user");
}

it('issues a token with the login of the tenant, valid only in that tenant', function () {
    $tokens = tokensOf(exchangeCode('acme', codeFor('acme', 'ana@example.com')));

    expect($tokens['token_type'])->toBe('Bearer')
        ->and($tokens['expires_in'])->toBeGreaterThan(1700)->toBeLessThanOrEqual(1800);

    requestUser('acme', $tokens['access_token'])->assertOk()->assertExactJson(['email' => 'ana@example.com']);
    requestUser('globex', $tokens['access_token'])->assertUnauthorized();
});

it('does not give a code of a tenant to a session of another tenant', function () {
    logIn('acme', 'ana@example.com');

    // Without the binding, globex reads the id 1 of the session and gives a code of Ben.
    startNewProcess();
    get(authorizeUrl('globex'))->assertRedirect('/tenants/globex/login');

    expect(Tenant::query()->findOrFail('globex')->run(fn (): int => DB::table('oauth_auth_codes')->count()))->toBe(0);

    // The session of acme ended there: it cannot be used from both.
    startNewProcess();
    get(authorizeUrl('acme'))->assertRedirect('/tenants/acme/login');
});

it('sends a session of another tenant to the login, in a page that requires a user', function () {
    Route::middleware([IdentifyTenant::class, 'web', 'auth:web'])
        ->get('tenants/{tenant}/test-page', fn (Request $request): string => (string) $request->user()?->email);
    logIn('acme', 'ana@example.com');

    startNewProcess();
    get('/tenants/acme/test-page')->assertOk()->assertContent('ana@example.com');

    // Ben has in globex the id of Ana.
    startNewProcess();
    get('/tenants/globex/test-page')->assertRedirect('/tenants/globex/login');
});

it('rejects in a tenant the code and the refresh token of another tenant', function () {
    $code = codeFor('acme', 'ana@example.com');

    exchangeCode('globex', $code)->assertBadRequest()->assertJsonPath('error', 'invalid_grant');

    $refreshToken = exchangeCode('acme', $code)->assertOk()->json('refresh_token');

    requestToken('globex', ['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken])
        ->assertBadRequest()
        ->assertJsonPath('error', 'invalid_grant');
});

it('gives a code only to a request with a code challenge', function () {
    logIn('acme', 'ana@example.com');

    startNewProcess();
    get(authorizeUrl('acme', ['code_challenge' => null, 'code_challenge_method' => null]))
        ->assertBadRequest()
        ->assertJsonPath('error', 'invalid_request');
});

it('returns only to the URL of the portal', function () {
    logIn('acme', 'ana@example.com');

    startNewProcess();
    get(authorizeUrl('acme', ['redirect_uri' => PORTAL_CALLBACK . '/other']))
        ->assertUnauthorized()
        ->assertJsonPath('error', 'invalid_client');
});

it('rejects a code with another verifier, and a code that was used', function () {
    $code = codeFor('acme', 'ana@example.com');

    exchangeCode('acme', $code, ['code_verifier' => strrev(CODE_VERIFIER)])
        ->assertBadRequest()
        ->assertJsonPath('error', 'invalid_grant');

    exchangeCode('acme', $code)->assertOk();
    exchangeCode('acme', $code)->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
});

it('replaces the refresh token and the access token each time that it is used', function () {
    $first = tokensOf(exchangeCode('acme', codeFor('acme', 'ana@example.com')));
    $refresh = ['grant_type' => 'refresh_token', 'refresh_token' => $first['refresh_token']];

    $second = tokensOf(requestToken('acme', $refresh));

    requestToken('acme', $refresh)->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
    requestUser('acme', $first['access_token'])->assertUnauthorized();
    requestUser('acme', $second['access_token'])->assertOk()->assertExactJson(['email' => 'ana@example.com']);
});

it('issues no token with another grant', function (string $grant, array $parameters) {
    $response = requestToken('acme', ['grant_type' => $grant, ...$parameters]);

    expect($response->getStatusCode())->toBeIn([400, 401])
        ->and($response->json())->not->toHaveKey('access_token')
        ->and($response->json('error'))->toBeIn(['unsupported_grant_type', 'unauthorized_client', 'invalid_client']);
})->with([
    'password'           => ['password', ['username' => 'ana@example.com', 'password' => 'password']],
    'client credentials' => ['client_credentials', []],
    'device'             => ['urn:ietf:params:oauth:grant-type:device_code', ['device_code' => 'code']],
    'personal access'    => ['personal_access', ['user_id' => 1]],
]);

it('does not offer the implicit grant', function () {
    logIn('acme', 'ana@example.com');

    startNewProcess();
    get(authorizeUrl('acme', ['response_type' => 'token']))
        ->assertBadRequest()
        ->assertJsonPath('error', 'unsupported_grant_type');
});

it('asks for the password again when the portal requests it, and then continues', function () {
    logIn('acme', 'ana@example.com');

    startNewProcess();
    get(authorizeUrl('acme', ['prompt' => 'login']))->assertRedirect('/tenants/acme/login');

    logIn('acme', 'ana@example.com')->assertRedirect(authorizeUrl('acme', ['prompt' => 'login']));

    startNewProcess();
    expect(get(authorizeUrl('acme', ['prompt' => 'login']))->headers->get('Location'))->toStartWith(PORTAL_CALLBACK . '?code=');
});

it('answers 400 when the portal requests the page of approval, which does not exist', function () {
    logIn('acme', 'ana@example.com');

    startNewProcess();
    get(authorizeUrl('acme', ['prompt' => 'consent']))->assertBadRequest();
});

it('revokes the access token and its refresh token on logout, and no others', function () {
    Tenant::query()->findOrFail('acme')->run(fn () => User::factory()->create(['email' => 'eva@example.com']));

    $loggedOut = tokensOf(exchangeCode('acme', codeFor('acme', 'ana@example.com')));
    $others = [];

    // Another device of Ana, another user of the tenant, and Ben, who has in globex the id of Ana.
    foreach ([['acme', 'ana@example.com'], ['acme', 'eva@example.com'], ['globex', 'ben@example.com']] as [$tenant, $email]) {
        startNewProcess();
        post("/tenants/{$tenant}/logout");
        $others[] = [$tenant, $email, tokensOf(exchangeCode($tenant, codeFor($tenant, $email)))];
    }

    startNewProcess();
    withToken($loggedOut['access_token'])->postJson('/api/tenants/acme/auth/logout')->assertNoContent();

    requestUser('acme', $loggedOut['access_token'])->assertUnauthorized();
    requestToken('acme', ['grant_type' => 'refresh_token', 'refresh_token' => $loggedOut['refresh_token']])
        ->assertBadRequest()
        ->assertJsonPath('error', 'invalid_grant');

    foreach ($others as [$tenant, $email, $tokens]) {
        requestUser($tenant, $tokens['access_token'])->assertOk()->assertExactJson(['email' => $email]);
        tokensOf(requestToken($tenant, ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']]));
    }
});

it('does not log out with the token of another tenant', function () {
    $tokens = tokensOf(exchangeCode('acme', codeFor('acme', 'ana@example.com')));

    startNewProcess();
    withToken($tokens['access_token'])->postJson('/api/tenants/globex/auth/logout')->assertUnauthorized();

    requestUser('acme', $tokens['access_token'])->assertOk();
});
