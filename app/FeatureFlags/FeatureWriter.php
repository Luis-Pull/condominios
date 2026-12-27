<?php

namespace App\FeatureFlags;

use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;

/**
 * The only place that sets the value of a feature at a level.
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
        $connection = DB::connection(config()->string('pennant.stores.database.connection'));

        try {
            $connection->transaction(function () use ($connection, $feature, $scope, $value): void {
                Feature::for($scope)->activate($feature, $value);

                // The separator keeps out the tenant `acme-2` and the site 12 when the level is `acme` or the site 1.
                $connection->table(config()->string('pennant.stores.database.table'))
                    ->where('name', Feature::name($feature))
                    ->where('scope', 'like', $scope->featureScopeSerialize() . '|%')
                    ->delete();
            });
        } finally {
            // Pennant also keeps in memory the values that it read or set, even when the transaction fails.
            Feature::flushCache();
        }
    }
}
