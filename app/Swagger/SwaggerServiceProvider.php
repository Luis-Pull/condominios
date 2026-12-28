<?php

namespace App\Swagger;

use App\Swagger\Http\Controllers\DocumentationController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use L5Swagger\Http\Controllers\SwaggerController;
use L5Swagger\L5SwaggerServiceProvider;

class SwaggerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->configureApiDocumentation();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'swagger');

        if (! $this->app->routesAreCached()) {
            Route::middleware('api')
                ->prefix('api')
                ->group(__DIR__ . '/routes/api.php');
        }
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

        // The routes of the package use its controller by name.
        $this->app->bind(SwaggerController::class, DocumentationController::class);
    }
}
