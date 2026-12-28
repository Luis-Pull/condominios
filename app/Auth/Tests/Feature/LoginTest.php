<?php

use App\Auth\Models\User;
use App\Tenancy\Models\Tenant;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Sleep;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\freezeTime;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withCookie;
use function Pest\Laravel\withServerVariables;

uses(InteractsWithTenants::class);

beforeEach(function () {
    // A failed login waits.
    Sleep::fake();

    Tenant::factory()->create(['id' => 'acme', 'name' => 'Acme <b>Sur</b>'])
        ->run(fn () => User::factory()->create(['email' => 'ana@example.com']));
});

it('shows the login page of the tenant, which no other site can put in a frame', function () {
    get('/tenants/acme/login')
        ->assertOk()
        ->assertSee('Acme <b>Sur</b>')
        ->assertDontSee('Acme <b>Sur</b>', escape: false)
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'");
});

it('answers 404 for the login page of a tenant that does not exist', function () {
    get('/tenants/nobody/login')->assertNotFound();
});

it('starts a new session when a person logs in, and says so in the page', function () {
    get('/tenants/acme/login');
    $session = Session::getId();

    post('/tenants/acme/login', ['email' => 'ana@example.com', 'password' => 'password'])
        ->assertRedirect('/tenants/acme/login');

    assertAuthenticated('web');
    expect(Session::getId())->not->toBe($session);

    get('/tenants/acme/login')->assertOk()->assertSee('ana@example.com')->assertSee('Cerrar sesión');
});

it('logs in a person who types the email with capital letters', function (string $stored, string $typed) {
    Tenant::query()->findOrFail('acme')->run(fn () => User::factory()->create(['email' => $stored]));

    post('/tenants/acme/login', ['email' => $typed, 'password' => 'password'])
        ->assertRedirect('/tenants/acme/login')
        ->assertSessionHasNoErrors();

    assertAuthenticated('web');
    expect(Auth::guard('web')->user()?->email)->toBe($stored);
})->with([
    'without accents' => ['luis@example.com', 'Luis@Example.com'],
    'with accents'    => ['íñigo@example.com', 'ÍÑIGO@example.com'],
]);

it('does not tell whether an email has an account', function (string $email) {
    post('/tenants/acme/login', ['email' => $email, 'password' => 'wrong'])
        ->assertRedirect('/tenants/acme/login')
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

    assertGuest('web');
    Sleep::assertSlept(fn (CarbonInterval $duration): bool => $duration->totalMilliseconds > 500);
})->with([
    'with an account'    => 'ana@example.com',
    'without an account' => 'nobody@example.com',
]);

it('rejects a login that is not valid', function (array $input, string $field, string $message) {
    post('/tenants/acme/login', $input)
        ->assertRedirect('/tenants/acme/login')
        ->assertSessionHasErrors([$field => $message]);

    assertGuest('web');
})->with([
    'no email'            => [['password' => 'password'], 'email', 'Escribe un correo válido.'],
    'not an email'        => [['email' => 'ana', 'password' => 'password'], 'email', 'Escribe un correo válido.'],
    'a list of emails'    => [['email' => ['ana@example.com'], 'password' => 'password'], 'email', 'Escribe un correo válido.'],
    'a null byte'         => [['email' => "a\0na@example.com", 'password' => 'password'], 'email', 'Escribe un correo válido.'],
    'not UTF-8'           => [['email' => "a\xffna@example.com", 'password' => 'password'], 'email', 'Escribe un correo válido.'],
    'no password'         => [['email' => 'ana@example.com'], 'password', 'Escribe tu contraseña.'],
    'a list of passwords' => [['email' => 'ana@example.com', 'password' => ['password']], 'password', 'Escribe tu contraseña.'],
]);

it('shows the error in the page after a login with a list as the email', function () {
    post('/tenants/acme/login', ['email' => ['ana@example.com'], 'password' => 'password'])
        ->assertRedirect('/tenants/acme/login');

    get('/tenants/acme/login')->assertOk()->assertSee('Escribe un correo válido.');
});

it('limits the attempts for one account, even with the right password', function () {
    freezeTime();

    foreach (range(1, 5) as $attempt) {
        post('/tenants/acme/login', ['email' => 'ana@example.com', 'password' => 'wrong']);
    }

    post('/tenants/acme/login', ['email' => 'Ana@example.com', 'password' => 'password'])
        ->assertRedirect('/tenants/acme/login')
        ->assertHeader('Retry-After', '60')
        ->assertSessionHasErrors(['email' => 'Demasiados intentos. Vuelve a intentarlo en 60 segundos.']);
    assertGuest('web');

    // From another address, the person can still log in.
    withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->post('/tenants/acme/login', ['email' => 'ana@example.com', 'password' => 'password']);
    assertAuthenticated('web');
});

it('limits the attempts from one address over many accounts', function () {
    foreach (range(1, 30) as $attempt) {
        post('/tenants/acme/login', ['email' => "person{$attempt}@example.com", 'password' => 'wrong']);
    }

    post('/tenants/acme/login', ['email' => 'ana@example.com', 'password' => 'password'])->assertHeader('Retry-After');
    assertGuest('web');
});

it('ends the session when the person logs out', function () {
    post('/tenants/acme/login', ['email' => 'ana@example.com', 'password' => 'password']);
    assertAuthenticated('web');

    post('/tenants/acme/logout')->assertRedirect('/tenants/acme/login');

    Auth::forgetGuards();
    get('/tenants/acme/login')->assertOk()->assertSee('Contraseña');
    assertGuest('web');
});

it('gives the form a token when it discards the session of another tenant', function () {
    Tenant::factory()->create(['id' => 'globex']);
    get('/tenants/acme/login');
    $token = Session::token();

    $response = get('/tenants/globex/login')->assertOk();

    expect(Session::token())->toHaveLength(40)
        ->and(Session::token() === $token)->toBeFalse();
    $response->assertSee('name="_token" value="' . Session::token() . '"', escape: false);
});

it('opens a central page with the session of a tenant, and keeps the session', function () {
    // The driver of the application, which writes the user of the guard in each session that it saves.
    config(['session.driver' => 'database', 'session.connection' => config()->string('database.default')]);
    $cookie = config()->string('session.cookie');

    // Each request of a browser starts without the session and the guard of the one before.
    $browse = function (string $path, string $session) use ($cookie) {
        tenancy()->end();
        Auth::forgetGuards();
        Session::forgetDrivers();
        app()->forgetInstance('auth.driver');
        app()->forgetInstance('session.store');

        return withCookie($cookie, $session)->get($path);
    };

    $session = (string) post('/tenants/acme/login', ['email' => 'ana@example.com', 'password' => 'password'])
        ->assertRedirect('/tenants/acme/login')
        ->getCookie($cookie)?->getValue();

    $browse('/', $session)->assertOk();
    assertGuest('web');

    $browse('/tenants/acme/login', $session)->assertOk()->assertSee('ana@example.com');
});
