<?php

use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Tests\Concerns\InteractsWithTenants;

uses(InteractsWithTenants::class);

/**
 * Write an access token and its refresh token, which has the same id, in the current tenant.
 */
function storeTokens(string $id, bool $revoked, Carbon $expiresAt, Carbon $refreshExpiresAt): void
{
    Passport::token()->forceFill([
        'id'         => $id,
        'user_id'    => 1,
        'client_id'  => Str::uuid()->toString(),
        'revoked'    => $revoked,
        'expires_at' => $expiresAt,
    ])->save();

    Passport::refreshToken()->forceFill([
        'id'              => $id,
        'access_token_id' => $id,
        'revoked'         => $revoked,
        'expires_at'      => $refreshExpiresAt,
    ])->save();
}

it('purges the revoked and the expired tokens of every tenant', function () {
    $tenants = collect(['acme', 'globex'])->map(fn (string $id): Tenant => Tenant::factory()->create(['id' => $id]));

    $tenants->each(fn (Tenant $tenant): mixed => $tenant->run(function (): void {
        storeTokens('revoked', true, now()->addMinutes(30), now()->addDays(30));
        storeTokens('expired', false, now()->subDays(38), now()->subDays(8));
        storeTokens('valid', false, now()->addMinutes(30), now()->addDays(30));
        // The portal can still use its refresh token, which needs the row of the access token.
        storeTokens('refreshable', false, now()->subDays(8), now()->addDays(22));
    }));

    expect(Artisan::call('tenants:run passport:purge'))->toBe(Command::SUCCESS);

    $tenants->each(fn (Tenant $tenant): mixed => $tenant->run(function (): void {
        // PostgreSQL fills the ids with spaces: the columns are char(80).
        $ids = fn (Token|RefreshToken $model): array => $model->newQuery()->orderBy('id')->get()
            ->map(fn (Token|RefreshToken $token): string => rtrim((string) $token->id))
            ->all();

        expect($ids(Passport::token()))->toBe(['refreshable', 'valid'])
            ->and($ids(Passport::refreshToken()))->toBe(['refreshable', 'valid']);
    }));
});

it('runs the purge every day', function () {
    $purges = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_ends_with((string) $event->command, ' tenants:run passport:purge'));

    expect($purges)->toHaveCount(1)
        ->and($purges->first()?->expression)->toBe('0 0 * * *');
});
