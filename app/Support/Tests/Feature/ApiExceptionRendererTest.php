<?php

use App\Auth\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\BackedEnumCaseNotFoundException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

beforeEach(function () {
    config(['app.debug' => false]);
});

/**
 * Register a route that throws the exception.
 */
function routeThatThrows(Throwable $exception, string $uri = 'api/testing'): void
{
    Route::get($uri, fn () => throw $exception);
}

/**
 * @param  array<string, mixed>|null  $errors
 * @return array{success: false, message: string, data: null, errors: array<string, mixed>|null}
 */
function errorEnvelope(string $message, ?array $errors = null): array
{
    return ['success' => false, 'message' => $message, 'data' => null, 'errors' => $errors];
}

it('puts the error of a route that does not exist in the envelope', function () {
    getJson('/api/missing')
        ->assertNotFound()
        ->assertExactJson(errorEnvelope('The route api/missing could not be found.'));
});

it('puts an exception in the envelope', function (Throwable $exception, int $status, string $message) {
    routeThatThrows($exception);

    getJson('/api/testing')
        ->assertStatus($status)
        ->assertExactJson(errorEnvelope($message));
})->with([
    'unauthenticated'                        => [fn () => new AuthenticationException, 401, 'Unauthenticated.'],
    'forbidden'                              => [fn () => new AuthorizationException, 403, 'This action is unauthorized.'],
    'model not found, without its class'     => [fn () => (new ModelNotFoundException)->setModel(User::class, [5]), 404, 'Not Found'],
    'enum case not found, without its class' => [fn () => new BackedEnumCaseNotFoundException(User::class, 'x'), 404, 'Not Found'],
    'conflict'                               => [fn () => new HttpException(409, 'The period is closed.'), 409, 'The period is closed.'],
    'no message'                             => [fn () => new HttpException(409), 409, 'Conflict'],
    'status without a standard text'         => [fn () => new HttpException(499), 499, 'Error'],
    'service unavailable'                    => [fn () => new HttpException(503, 'Service Unavailable'), 503, 'Service Unavailable'],
    'unexpected exception, without details'  => [fn () => new RuntimeException('secret detail'), 500, 'Server Error'],
]);

it('shows the message of an unexpected exception in debug mode', function () {
    config(['app.debug' => true]);
    routeThatThrows(new RuntimeException('What failed'));

    getJson('/api/testing')
        ->assertInternalServerError()
        ->assertExactJson(errorEnvelope('What failed'));
});

it('puts the messages of each field of a failed validation in the envelope', function () {
    Route::post('api/testing', fn (Request $request) => $request->validate(['name' => 'required']));

    postJson('/api/testing')
        ->assertUnprocessable()
        ->assertExactJson(errorEnvelope('The name field is required.', ['name' => ['The name field is required.']]));
});

it('uses the envelope for a request that does not ask for JSON', function () {
    Route::post('api/testing', fn (Request $request) => $request->validate(['name' => 'required']));

    post('/api/testing')
        ->assertUnprocessable()
        ->assertExactJson(errorEnvelope('The name field is required.', ['name' => ['The name field is required.']]));
});

it('answers 401 in the envelope to a guest that does not ask for JSON', function () {
    Route::get('api/testing', fn () => 'private')->middleware('auth');

    get('/api/testing')
        ->assertUnauthorized()
        ->assertExactJson(errorEnvelope('Unauthenticated.'));
});

it('puts the error of a path that is not valid UTF-8 in the envelope', function () {
    get('/api/%ff')
        ->assertBadRequest()
        ->assertExactJson(errorEnvelope('Malformed URL.'));
});

it('keeps the headers of the exception', function () {
    routeThatThrows(new TooManyRequestsHttpException(30, 'Too Many Attempts.'));

    getJson('/api/testing')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After', '30')
        ->assertExactJson(errorEnvelope('Too Many Attempts.'));
});

it('keeps the response that an exception carries', function (Throwable $exception) {
    routeThatThrows($exception);

    getJson('/api/testing')
        ->assertStatus(418)
        ->assertExactJson(['custom' => true]);
})->with([
    'response exception'   => [fn () => new HttpResponseException(response()->json(['custom' => true], 418))],
    'validation exception' => [fn () => new ValidationException(validator([], []), response()->json(['custom' => true], 418))],
]);

it('leaves the errors outside the api to Laravel', function () {
    routeThatThrows(new HttpException(409, 'The period is closed.'), 'testing');

    getJson('/testing')
        ->assertConflict()
        ->assertExactJson(['message' => 'The period is closed.']);

    get('/testing')
        ->assertConflict()
        ->assertHeader('Content-Type', 'text/html; charset=utf-8');
});
