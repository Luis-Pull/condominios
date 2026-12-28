<?php

namespace Tests\Support;

use App\Auth\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * What a test of a module needs to check a column that names a user.
 */
final class UserReference
{
    /**
     * Assert that the column of the records of a factory accepts only a user of the current tenant, and that the
     * user cannot be deleted while a record names it.
     *
     * @template TModel of Model
     *
     * @param  Factory<TModel>  $factory
     */
    public static function assertEnforced(Factory $factory, string $column): void
    {
        $user = User::factory()->create();
        // It has another tenant in the same database: its id exists, but not in this tenant.
        $foreigner = User::factory()->create(['tenant_id' => 'globex']);
        $missingId = $foreigner->id + 1000;
        $isForeignKeyError = function (QueryException $exception): void {
            expect(strtolower($exception->getMessage()))->toContain('foreign key constraint');
        };

        expect(fn () => $factory->create([$column => $missingId]))->toThrow($isForeignKeyError)
            ->and(fn () => $factory->create([$column => $foreigner->id]))->toThrow($isForeignKeyError);

        $record = $factory->create([$column => $user->id]);

        expect(fn () => $user->delete())->toThrow($isForeignKeyError)
            ->and($user->fresh())->not->toBeNull()
            ->and($record->fresh()?->getAttribute($column))->toBe($user->id);
    }
}
