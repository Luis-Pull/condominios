<?php

namespace App\FeatureFlags\Console\Commands;

class ActivateFeature extends SetFeatureCommand
{
    protected $name = 'features:activate';

    protected $description = 'Activate a feature for a tenant, a site or a department, and reset the levels under it';

    protected function active(): bool
    {
        return true;
    }
}
