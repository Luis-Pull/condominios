<?php

namespace App\FeatureFlags\Console\Commands;

class DeactivateFeature extends SetFeatureCommand
{
    protected $name = 'features:deactivate';

    protected $description = 'Deactivate a feature for a tenant, a site or a department, and reset the levels under it';

    protected function active(): bool
    {
        return false;
    }
}
