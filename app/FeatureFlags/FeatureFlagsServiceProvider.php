<?php

namespace App\FeatureFlags;

use App\FeatureFlags\Console\Commands\ActivateFeature;
use App\FeatureFlags\Console\Commands\DeactivateFeature;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;

class FeatureFlagsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Feature::resolveScopeUsing(new DefaultFeatureScope);

        $this->commands([ActivateFeature::class, DeactivateFeature::class]);
    }
}
