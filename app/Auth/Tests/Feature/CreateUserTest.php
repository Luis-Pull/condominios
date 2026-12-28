<?php

use App\Auth\Models\User;
use App\Registry\Models\TenantRole;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Symfony\Component\Console\Exception\RuntimeException;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\artisan;
use function Pest\Laravel\freezeTime;

uses(InteractsWithTenants::class);

const MANAGER_PASSWORD = 'correct horse battery';

/**
 * The command, with the answers to its two questions. With no answers, it must fail before it asks.
 *
 * @param  list<string>  $answers
 */
function createManager(array $answers = [], string $tenant = 'acme', string $email = 'ana@example.com', string $name = 'Ana Pérez'): PendingCommand
{
    $command = artisan('users:create', ['tenant' => $tenant, 'email' => $email, 'name' => $name, '--manager' => true]);

    if (is_int($command)) {
        throw new LogicException('The command ran without the answers to its questions.');
    }

    foreach ($answers as $index => $answer) {
        $command->expectsQuestion(['Password', 'Repeat the password'][$index], $answer);
    }

    return $command;
}

function inTenant(string $id, Closure $callback): void
{
    Tenant::query()->findOrFail($id)->run($callback);
}

function expectAccounts(int $users, int $roles, string $tenant = 'acme'): void
{
    inTenant($tenant, function () use ($users, $roles): void {
        expect(User::query()->count())->toBe($users)
            ->and(TenantRole::query()->count())->toBe($roles);
    });
}

beforeEach(function () {
    Tenant::factory()->create(['id' => 'acme']);
});

it('creates a user that is a manager from today, only in the tenant that it names', function () {
    freezeTime();
    Tenant::factory()->create(['id' => 'globex']);

    createManager([MANAGER_PASSWORD, MANAGER_PASSWORD])
        ->expectsOutput('Manager [ana@example.com] created in the tenant [acme].')
        ->doesntExpectOutputToContain(MANAGER_PASSWORD)
        ->assertExitCode(Command::SUCCESS)
        ->run();

    expect(tenancy()->initialized)->toBeFalse();
    expectAccounts(1, 1);
    expectAccounts(0, 0, 'globex');

    inTenant('acme', function (): void {
        $user = User::query()->sole();
        $role = $user->tenantRoles()->sole();

        expect($user->email)->toBe('ana@example.com')
            ->and($user->name)->toBe('Ana Pérez')
            ->and($role->role)->toBe(TenantRole::ROLE_MANAGER)
            ->and($role->starts_on->toDateString())->toBe(today()->toDateString())
            ->and($role->ends_on)->toBeNull();
    });
});

it('stores the hash of the password', function () {
    createManager([MANAGER_PASSWORD, MANAGER_PASSWORD])->assertExitCode(Command::SUCCESS)->run();

    inTenant('acme', function (): void {
        $stored = User::query()->sole()->password;

        expect($stored)->not->toBe(MANAGER_PASSWORD)
            ->and(Hash::isHashed($stored))->toBeTrue()
            ->and(Hash::check(MANAGER_PASSWORD, $stored))->toBeTrue();
    });
});

it('fails for a tenant that does not exist', function () {
    createManager(tenant: 'globex')
        ->expectsOutput('The tenant [globex] does not exist.')
        ->assertExitCode(Command::FAILURE)
        ->run();

    expectAccounts(0, 0);
});

it('fails when the tenant has a manager, also on the last day of its role', function (?string $endsOn) {
    inTenant('acme', fn () => TenantRole::factory()->create(['ends_on' => $endsOn]));

    createManager()
        ->expectsOutput('The tenant [acme] already has a manager.')
        ->assertExitCode(Command::FAILURE)
        ->run();

    expectAccounts(1, 1);
})->with([
    'without an end' => [null],
    'ends today'     => [fn (): string => today()->toDateString()],
]);

it('creates a manager when the role of the previous one has ended', function () {
    inTenant('acme', fn () => TenantRole::factory()->create(['ends_on' => today()->subDay()]));

    createManager([MANAGER_PASSWORD, MANAGER_PASSWORD])->assertExitCode(Command::SUCCESS)->run();

    expectAccounts(2, 2);
});

it('fails for the email of a user of the tenant, and does not make that user a manager', function () {
    inTenant('acme', fn () => User::factory()->create(['email' => 'ana@example.com']));

    createManager()
        ->expectsOutput('The tenant [acme] already has a user with the email [ana@example.com].')
        ->assertExitCode(Command::FAILURE)
        ->run();

    expectAccounts(1, 0);
});

it('fails for an email or a name that is not valid', function (string $email, string $name, string $message) {
    createManager(email: $email, name: $name)
        ->expectsOutput($message)
        ->assertExitCode(Command::FAILURE)
        ->run();

    expectAccounts(0, 0);
})->with([
    'not an email'         => ['ana', 'Ana', 'The email field must be a valid email address.'],
    'uppercase email'      => ['Ana@example.com', 'Ana', 'The email field must be lowercase.'],
    'email, null byte'     => ["ana\0@example.com", 'Ana', 'The email field format is invalid.'],
    'blank name'           => ['ana@example.com', ' ', 'The name field is required.'],
    'name, 256 characters' => ['ana@example.com', str_repeat('a', 256), 'The name field must not be greater than 255 characters.'],
]);

it('fails for a password that is not valid, and does not show it', function (string $password, string $confirmation, string $message) {
    createManager([$password, $confirmation])
        ->expectsOutput($message)
        ->doesntExpectOutputToContain($password)
        ->assertExitCode(Command::FAILURE)
        ->run();

    expectAccounts(0, 0);
})->with([
    'short'              => ['Zq7#kfw', 'Zq7#kfw', 'The password field must be at least 8 characters.'],
    'other confirmation' => [MANAGER_PASSWORD, 'correct horse', 'The password field confirmation does not match.'],
]);

it('fails when it cannot ask for the password', function () {
    $exitCode = Artisan::call('users:create acme ana@example.com Ana --manager --no-interaction');

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('The password field is required.');
    expectAccounts(0, 0);
});

it('creates no user when its role cannot be created', function () {
    TenantRole::creating(fn () => throw new LogicException('No role.'));

    expect(fn () => createManager([MANAGER_PASSWORD, MANAGER_PASSWORD])->run())->toThrow(LogicException::class, 'No role.')
        ->and(tenancy()->initialized)->toBeFalse();
    expectAccounts(0, 0);
});

it('fails without the option of the manager, because no other user can be created', function () {
    $exitCode = Artisan::call('users:create', ['tenant' => 'acme', 'email' => 'ana@example.com', 'name' => 'Ana Pérez']);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('Only the first manager of a tenant can be created: add the option --manager.');
    expectAccounts(0, 0);
});

it('has no option for the password', function () {
    expect(fn () => Artisan::call('users:create acme ana@example.com Ana --manager --password=secret'))
        ->toThrow(RuntimeException::class, 'The "--password" option does not exist.');
});
