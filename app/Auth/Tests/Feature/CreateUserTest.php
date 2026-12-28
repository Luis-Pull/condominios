<?php

use App\Auth\Models\User;
use App\Registry\Models\TenantRole;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travelTo;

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

/**
 * The command, with what the operator types in its standard input.
 *
 * @return array{int, string} The exit code and the output.
 */
function createManagerTyping(string $typed): array
{
    $stream = fopen('php://memory', 'r+') ?: throw new LogicException('No stream.');
    fwrite($stream, $typed);
    rewind($stream);

    $input = new ArrayInput(['command' => 'users:create', 'tenant' => 'acme', 'email' => 'ana@example.com', 'name' => 'Ana', '--manager' => true]);
    $input->setStream($stream);
    $output = new BufferedOutput;

    return [Artisan::handle($input, $output), $output->fetch()];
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

it('creates a user that is a manager, only in the tenant that it names', function () {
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
            ->and($role->ends_on)->toBeNull();
    });
});

it('starts the role on the earliest current day in the world', function (string $now, string $startsOn) {
    travelTo(new DateTimeImmutable($now));

    createManager([MANAGER_PASSWORD, MANAGER_PASSWORD])->assertExitCode(Command::SUCCESS)->run();

    inTenant('acme', function () use ($startsOn): void {
        expect(TenantRole::query()->sole()->starts_on->toDateString())->toBe($startsOn);
    });
})->with([
    'evening of the 27th in Buenos Aires' => ['2026-12-28T01:00:00Z', '2026-12-27'],
    'last minute of the 27th at UTC-12'   => ['2026-12-28T11:59:00Z', '2026-12-27'],
    'the 28th in the whole world'         => ['2026-12-28T12:00:00Z', '2026-12-28'],
]);

it('stores the hash of the password', function () {
    createManager([MANAGER_PASSWORD, MANAGER_PASSWORD])->assertExitCode(Command::SUCCESS)->run();

    inTenant('acme', function (): void {
        $stored = User::query()->sole()->password;

        expect($stored)->not->toBe(MANAGER_PASSWORD)
            ->and(Hash::isHashed($stored))->toBeTrue()
            ->and(Hash::check(MANAGER_PASSWORD, $stored))->toBeTrue();
    });
});

it('stores the password as it was typed, with its spaces and without the line break', function (string $lineBreak) {
    $typed = '  ' . MANAGER_PASSWORD . ' ';

    [$exitCode, $output] = createManagerTyping($typed . $lineBreak . $typed . $lineBreak);

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and($output)->not->toContain(MANAGER_PASSWORD);
    inTenant('acme', function () use ($typed): void {
        expect(Hash::check($typed, User::query()->sole()->password))->toBeTrue();
    });
})->with(['LF' => ["\n"], 'CRLF' => ["\r\n"]]);

it('fails for a password that is empty, or repeated with other spaces', function (string $typed, string $message) {
    [$exitCode, $output] = createManagerTyping($typed);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and($output)->toContain($message);
    expectAccounts(0, 0);
})->with([
    'empty'        => ["\n\n", 'The password field is required.'],
    'other spaces' => [MANAGER_PASSWORD . " \n" . MANAGER_PASSWORD . "\n", 'The password field confirmation does not match.'],
]);

it('fails for a tenant that does not exist', function () {
    createManager(tenant: 'globex')
        ->expectsOutput('The tenant [globex] does not exist.')
        ->assertExitCode(Command::FAILURE)
        ->run();

    expectAccounts(0, 0);
});

it('creates another manager in a tenant that has one', function () {
    inTenant('acme', fn () => TenantRole::factory()->create(['role' => TenantRole::ROLE_MANAGER]));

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
        ->and(Artisan::output())->toContain('Only a manager can be created: add the option --manager.');
    expectAccounts(0, 0);
});

it('has no option for the password', function () {
    expect(fn () => Artisan::call('users:create acme ana@example.com Ana --manager --password=secret'))
        ->toThrow(RuntimeException::class, 'The "--password" option does not exist.');
});
