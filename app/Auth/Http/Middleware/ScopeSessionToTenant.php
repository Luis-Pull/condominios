<?php

namespace App\Auth\Http\Middleware;

use App\Tenancy\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Tenancy;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes a session belong to one tenant. Every tenant shares the host and its cookie, and the session keeps only
 * the id of the user, which in another tenant is another person: a session of another tenant is discarded
 * before anything reads its user.
 *
 * It is in the group `web`, so a page that a module adds to a tenant has it too. Outside a tenant it does nothing.
 */
class ScopeSessionToTenant
{
    private const string SESSION_KEY = 'tenant_id';

    public function __construct(private Tenancy $tenancy) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->tenancy->tenant;

        if (! $tenant instanceof Tenant) {
            return $next($request);
        }

        $session = $request->session();

        if ($session->get(self::SESSION_KEY) !== $tenant->id) {
            $session->invalidate();
            // The new session needs its own token, or the form of the page would be sent without one.
            $session->regenerateToken();
        }

        $session->put(self::SESSION_KEY, $tenant->id);

        $response = $next($request);

        // What runs after may start a new session, as Passport does to ask for the password again.
        $session->put(self::SESSION_KEY, $tenant->id);

        return $response;
    }
}
