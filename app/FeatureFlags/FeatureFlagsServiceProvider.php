<?php

namespace App\FeatureFlags;

use App\FeatureFlags\Console\Commands\ActivateFeature;
use App\FeatureFlags\Console\Commands\DeactivateFeature;
use App\Tenancy\Http\Middleware\IdentifyTenant;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;

class FeatureFlagsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Feature::resolveScopeUsing(new DefaultFeatureScope);
        $this->discoverFeatures();

        $this->commands([ActivateFeature::class, DeactivateFeature::class]);

        if (! $this->app->routesAreCached()) {
            Route::middleware(['api', IdentifyTenant::class])
                ->prefix('api/tenants/{tenant}/features')
                ->name('tenants.features.')
                ->group(__DIR__ . '/routes/api.php');
        }
    }

    /**
     * Define the feature classes of every module, in `app/<Module>/Features/`. Pennant lists only the
     * features that are defined, and defines a class by itself only when something checks it.
     */
    private function discoverFeatures(): void
    {
        foreach (glob(app_path('*/Features')) ?: [] as $path) {
            Feature::discover('App\\' . basename(dirname($path)) . '\\Features', $path);
        }
    }
}
