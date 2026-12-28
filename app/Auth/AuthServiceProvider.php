<?php

namespace App\Auth;

use App\Auth\Console\Commands\CreateUser;
use App\Auth\Console\Commands\SyncClients;
use App\Auth\Http\Middleware\ScopeSessionToTenant;
use App\Auth\Models\Client;
use App\Auth\Models\User;
use App\Tenancy\Http\Middleware\IdentifyTenant;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Stancl\Tenancy\Events\RevertedToCentralContext;
use Stancl\Tenancy\Events\TenancyBootstrapped;

/**
 * The accounts of the people that use a tenant, and the tokens that the portal gets for them.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The routes of the package are central, and the clients and the tokens are in the database of each tenant:
        // routes/web.php has the two that are used, inside a tenant.
        Passport::ignoreRoutes();
        Passport::$deviceCodeGrantEnabled = false;

        $this->documentSecurityScheme();
    }

    public function boot(): void
    {
        // The tables of a tenant are not here: tenants:migrate reads them from the paths of config/tenancy.php.
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'auth');
        $this->commands([CreateUser::class, SyncClients::class]);

        Passport::useClientModel(Client::class);
        // Every client is of the platform and needs no approval, so there is no page to ask for it.
        Passport::authorizationView(fn () => abort(400, 'There is no page to approve an application.'));
        Passport::tokensExpireIn(CarbonInterval::minutes(config()->integer('passport.access_token_minutes')));
        Passport::refreshTokensExpireIn(CarbonInterval::days(config()->integer('passport.refresh_token_days')));

        // It replaces the driver `eloquent`, and has no name of its own, because Passport looks for that one.
        Auth::provider('eloquent', $this->userProvider(...));

        RateLimiter::for('login', $this->loginLimits(...));

        // In a group, and not in the routes of this module, so the page of another module has it too.
        $kernel = $this->app->make(Kernel::class);
        $kernel->appendMiddlewareToGroup('web', ScopeSessionToTenant::class);
        $kernel->addToMiddlewarePriorityAfter(StartSession::class, ScopeSessionToTenant::class);

        if (! $this->app->routesAreCached()) {
            Route::middleware(IdentifyTenant::class)
                ->prefix('tenants/{tenant}')
                ->name('tenants.')
                ->group(__DIR__ . '/routes/web.php');
        }

        Event::listen([TenancyBootstrapped::class, RevertedToCentralContext::class], $this->forgetPasswordBroker(...));
    }

    /**
     * Add to the documentation of the API how the portal gets a token, as the scheme `oauth2`.
     *
     * It is in the configuration of L5-Swagger, and not in an attribute, because the attribute of a scheme that
     * no endpoint uses is left out of the documentation.
     */
    private function documentSecurityScheme(): void
    {
        config(['l5-swagger.defaults.securityDefinitions.securitySchemes.oauth2' => [
            'type'        => 'oauth2',
            'description' => 'Authorization code grant with PKCE (`code_challenge_method=S256`), for a public client '
                . 'without a secret. The person logs in at `/tenants/{tenant}/login` and returns to the `redirect_uri` with a '
                . 'code, which is exchanged for an access token and a refresh token. Each use of a refresh token replaces it. '
                . 'A token is valid only in the tenant that issued it. In the URLs, `{tenant}` is the id of the tenant.',
            'flows' => [
                'authorizationCode' => [
                    'authorizationUrl' => '/tenants/{tenant}/oauth/authorize',
                    'tokenUrl'         => '/tenants/{tenant}/oauth/token',
                    'refreshUrl'       => '/tenants/{tenant}/oauth/token',
                    // An object, which the standard asks for: an empty array would be a list.
                    'scopes' => (object) [],
                ],
            ],
        ]]);
    }

    /**
     * @param  array{driver: string, model: class-string<User>}  $config
     */
    private function userProvider(Application $app, array $config): TenantUserProvider
    {
        return new TenantUserProvider($app->make('hash'), $config['model']);
    }

    /**
     * The attempts per minute to log in: few for one account, and more for one address, which people can share.
     *
     * @return list<Limit>
     */
    private function loginLimits(Request $request): array
    {
        // The email is not validated yet: it can be anything.
        $account = Str::lower(serialize([tenant('id'), $request->ip(), $request->input('email')]));

        return [
            Limit::perMinute(5)->by('account|' . $account)->response($this->rejectLogin(...)),
            Limit::perMinute(30)->by('address|' . $request->ip())->response($this->rejectLogin(...)),
        ];
    }

    /**
     * @param  array{'Retry-After': int}  $headers
     */
    private function rejectLogin(Request $request, array $headers): RedirectResponse
    {
        return redirect()
            ->route('tenants.login', ['tenant' => tenant('id')])
            ->withHeaders($headers)
            ->withErrors(['email' => "Demasiados intentos. Vuelve a intentarlo en {$headers['Retry-After']} segundos."]);
    }

    /**
     * Make the next use of the password broker build it again, with the connection of the current tenant.
     *
     * The broker keeps the connection it was built with. In a process that serves several tenants,
     * such as a queue worker, it would write the token of a tenant in the database of another one.
     */
    private function forgetPasswordBroker(): void
    {
        $this->app->forgetInstance('auth.password');
        Password::clearResolvedInstance('auth.password');
    }
}
