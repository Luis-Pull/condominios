<?php

use App\Auth\Models\User;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithTenants;

uses(InteractsWithTenants::class);

it('creates the tables of the users in the database of the tenant, not in the central one', function () {
    $tenant = Tenant::factory()->create();

    expect($tenant->run(fn (): bool => Schema::hasTable('users') && Schema::hasTable('password_reset_tokens')))->toBeTrue()
        ->and(Schema::hasTable('users'))->toBeFalse()
        ->and(Schema::hasTable('password_reset_tokens'))->toBeFalse();
});

it('gives a new user the id of its tenant', function () {
    foreach (['acme', 'globex'] as $id) {
        Tenant::factory()->create(['id' => $id])->run(function () use ($id): void {
            expect(User::factory()->create()->refresh()->tenant_id)->toBe($id);
        });
    }
});

it('repeats an email between tenants, but not in one', function () {
    foreach (['acme', 'globex'] as $id) {
        Tenant::factory()->create(['id' => $id])->run(function (): void {
            User::factory()->create(['email' => 'ana@example.com']);

            expect(fn () => User::factory()->create(['email' => 'ana@example.com']))->toThrow(UniqueConstraintViolationException::class)
                ->and(User::query()->count())->toBe(1);
        });
    }
});

it('checks the credentials with the users of the current tenant', function () {
    $acme = Tenant::factory()->create(['id' => 'acme']);
    $globex = Tenant::factory()->create(['id' => 'globex']);
    $credentials = ['email' => 'ana@example.com', 'password' => 'secret-of-acme'];

    $acme->run(fn () => User::factory()->create($credentials));
    $globex->run(fn () => User::factory()->create(['email' => 'ana@example.com', 'password' => 'secret-of-globex']));

    expect($acme->run(fn (): bool => Auth::validate($credentials)))->toBeTrue()
        ->and($globex->run(fn (): bool => Auth::validate($credentials)))->toBeFalse();
});

it('keeps the token that resets a password in the database of the tenant', function () {
    Tenant::factory()->create(['id' => 'acme'])->run(function (): void {
        $user = User::factory()->create();

        Password::createToken($user);
        // The second token replaces the first one.
        $token = Password::createToken($user);

        expect(Password::tokenExists($user, $token))->toBeTrue()
            ->and(DB::table('password_reset_tokens')->pluck('tenant_id')->all())->toBe(['acme']);
    });
});

it('keeps each token in the database of its tenant when one process serves several tenants', function () {
    $acme = Tenant::factory()->create(['id' => 'acme']);
    $globex = Tenant::factory()->create(['id' => 'globex']);
    $createToken = fn (string $email): string => Password::createToken(User::factory()->create(['email' => $email]));
    $emailsWithToken = fn (): array => DB::table('password_reset_tokens')->orderBy('email')->pluck('email')->all();

    $acme->run(fn (): string => $createToken('first@example.com'));
    $globex->run(fn (): string => $createToken('ana@example.com'));
    $token = '';
    $acme->run(function () use (&$token, $createToken): void {
        $token = $createToken('ana@example.com');
    });

    $acceptsToken = fn (): bool => Password::tokenExists(User::query()->where('email', 'ana@example.com')->sole(), $token);

    expect($acme->run($emailsWithToken))->toBe(['ana@example.com', 'first@example.com'])
        ->and($globex->run($emailsWithToken))->toBe(['ana@example.com'])
        ->and($acme->run($acceptsToken))->toBeTrue()
        ->and($globex->run($acceptsToken))->toBeFalse();
});

it('has a foreign key in every column of a module that names a user', function () {
    $columns = [];
    $keys = [];

    Tenant::factory()->create()->run(function () use (&$columns, &$keys): void {
        // The tables of the modules have a prefix; the ones of the framework and the packages do not.
        $tables = array_filter(
            Schema::getTableListing(schemaQualified: false),
            fn (string $table): bool => preg_match('/^[A-Z]{3}_/', $table) === 1,
        );

        foreach ($tables as $table) {
            foreach (Schema::getColumnListing($table) as $column) {
                if (preg_match('/(^|_)(user_id|by)$/', $column) === 1) {
                    $columns[] = "{$table}.{$column}";
                }
            }

            foreach (Schema::getForeignKeys($table) as $key) {
                if ($key['foreign_table'] === 'users') {
                    expect($key['columns'][0])->toBe('tenant_id')
                        ->and($key['foreign_columns'])->toBe(['tenant_id', 'id'])
                        ->and($key['on_delete'])->toBe('restrict');
                    $keys[] = "{$table}.{$key['columns'][1]}";
                }
            }
        }
    });

    expect($columns)->not->toBeEmpty()
        ->and($keys)->toEqualCanonicalizing($columns);
});
