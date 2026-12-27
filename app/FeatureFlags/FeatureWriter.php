<?php

namespace App\FeatureFlags;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;

/**
 * The only place that sets the value of a feature at a level, or forgets the values of a level.
 *
 * Pennant keeps the value of every level that it resolved, so to activate a feature of a tenant with
 * Pennant alone does not reach its sites and departments that already have a value.
 */
class FeatureWriter
{
    /**
     * Set the value at the level, and delete the values of the levels under it: each one is resolved
     * again the next time that it is checked. That includes a value that was set for one of them.
     */
    public function set(string $feature, FeatureScope $scope, mixed $value): void
    {
        try {
            $this->connection()->transaction(function () use ($feature, $scope, $value): void {
                Feature::for($scope)->activate($feature, $value);

                $this->stored()
                    ->where('name', Feature::name($feature))
                    ->where('scope', 'like', $this->under($scope))
                    ->delete();
            });
        } finally {
            // Pennant also keeps in memory the values that it read or set, even when the transaction fails.
            Feature::flushCache();
        }
    }

    /**
     * Delete the values of every feature at the level and at the levels under it, also of a feature
     * that is no longer defined. For a level that no longer exists: one that does resolves them again.
     */
    public function forget(FeatureScope $scope): void
    {
        $this->stored()
            ->where('scope', $scope->featureScopeSerialize())
            ->orWhere('scope', 'like', $this->under($scope))
            ->delete();

        Feature::flushCache();
    }

    /**
     * The pattern of the levels under the level. The separator keeps out the tenant `acme-2` and the
     * site 12 when the level is `acme` or the site 1.
     */
    private function under(FeatureScope $scope): string
    {
        return $scope->featureScopeSerialize() . '|%';
    }

    private function stored(): Builder
    {
        return $this->connection()->table(config()->string('pennant.stores.database.table'));
    }

    private function connection(): ConnectionInterface
    {
        return DB::connection(config()->string('pennant.stores.database.connection'));
    }
}
