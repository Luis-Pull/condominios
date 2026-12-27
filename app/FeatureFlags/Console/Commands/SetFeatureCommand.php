<?php

namespace App\FeatureFlags\Console\Commands;

use App\FeatureFlags\FeatureScope;
use App\FeatureFlags\FeatureWriter;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Laravel\Pennant\Feature;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

/**
 * Sets a feature at the most specific level that the command names, and resets the levels under it.
 *
 * The parameters are not in a signature, whose options accept no value: `--site` without its id would
 * set the feature for the whole tenant.
 */
abstract class SetFeatureCommand extends Command
{
    /**
     * Whether the command activates the feature.
     */
    abstract protected function active(): bool;

    public function handle(FeatureWriter $features): int
    {
        /** @var array{feature: string, tenant: string} $arguments */
        $arguments = $this->arguments();
        $feature = Feature::name($arguments['feature']);

        // Pennant stores any name: a misspelled one would look as if it had worked.
        if (! in_array($feature, Feature::defined(), true)) {
            $this->error("The feature [{$feature}] is not defined.");

            return self::FAILURE;
        }

        try {
            $scope = $this->scope($arguments['tenant']);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $features->set($feature, $scope, $this->active());

        $state = $this->active() ? 'activated' : 'deactivated';
        $this->info("Feature [{$feature}] {$state} for [{$scope->featureScopeSerialize()}]. The levels under it were reset.");

        return self::SUCCESS;
    }

    /**
     * @return list<InputArgument>
     */
    protected function getArguments(): array
    {
        return [
            new InputArgument('feature', InputArgument::REQUIRED, 'The name of the feature, like reservations'),
            new InputArgument('tenant', InputArgument::REQUIRED, 'The id of the tenant, like acme'),
        ];
    }

    /**
     * @return list<InputOption>
     */
    protected function getOptions(): array
    {
        return [
            new InputOption('site', null, InputOption::VALUE_REQUIRED, 'The id of a site of the tenant'),
            new InputOption('department', null, InputOption::VALUE_REQUIRED, 'The id of a department of the site'),
        ];
    }

    /**
     * The level that the command names.
     *
     * @throws InvalidArgumentException When the level does not exist.
     */
    private function scope(string $tenantId): FeatureScope
    {
        /** @var array{site: string|null, department: string|null} $options */
        $options = $this->options();
        ['site' => $siteId, 'department' => $departmentId] = $options;

        if ($departmentId !== null && $siteId === null) {
            throw new InvalidArgumentException('The option --department needs the option --site.');
        }

        $tenant = Tenant::query()->find($tenantId)
            ?? throw new InvalidArgumentException("The tenant [{$tenantId}] does not exist.");

        // Tenant::run() would stay in the tenant after an exception.
        tenancy()->initialize($tenant);

        try {
            return $this->scopeIn($tenant, $siteId, $departmentId);
        } finally {
            tenancy()->end();
        }
    }

    private function scopeIn(Tenant $tenant, ?string $siteId, ?string $departmentId): FeatureScope
    {
        if ($siteId === null) {
            return new FeatureScope($tenant->id);
        }

        $site = Site::query()->find($this->key($siteId))
            ?? throw new InvalidArgumentException("The tenant [{$tenant->id}] has no site [{$siteId}].");

        if ($departmentId === null) {
            return new FeatureScope($tenant->id, $site->id);
        }

        $department = $site->departments()->find($this->key($departmentId))
            ?? throw new InvalidArgumentException("The site [{$site->id}] has no department [{$departmentId}].");

        return new FeatureScope($tenant->id, $site->id, $department->id);
    }

    /**
     * The id as a number, or null, which no row has: PostgreSQL rejects a query with any other text.
     */
    private function key(string $id): ?int
    {
        return filter_var($id, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
    }
}
