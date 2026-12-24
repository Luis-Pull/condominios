<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use L5Swagger\L5SwaggerServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->configureApiDocumentation();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Set what the documentation of the API changes from the defaults of L5-Swagger.
     *
     * The package is a development dependency: where it is not installed, as in production,
     * the application has no documentation and nothing is configured.
     *
     * This runs when the providers are registered: the package reads the path of its routes
     * when it boots.
     */
    private function configureApiDocumentation(): void
    {
        if (! class_exists(L5SwaggerServiceProvider::class)) {
            return;
        }

        config([
            'l5-swagger.documentations.default.api.title'           => config('app.name'),
            'l5-swagger.documentations.default.routes.docs'         => 'api/docs',
            'l5-swagger.defaults.constants.API_DOCUMENTATION_TITLE' => config('app.name'),
        ]);
    }
}
