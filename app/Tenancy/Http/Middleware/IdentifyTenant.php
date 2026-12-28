<?php

namespace App\Tenancy\Http\Middleware;

use App\Tenancy\Exceptions\TenantNotFoundException;
use App\Tenancy\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedByPathException;
use Stancl\Tenancy\Resolvers\PathTenantResolver;
use Stancl\Tenancy\Tenancy;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs a route under `/api/tenants/{tenant}`, or a page under `/tenants/{tenant}`, in the database of that tenant.
 */
class IdentifyTenant
{
    public function __construct(private Tenancy $tenancy, private PathTenantResolver $resolver) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Route $route */
        $route = $request->route();
        $id = $route->parameter('tenant');

        // An id that no tenant can have does not reach the database, which rejects some, like a null byte.
        if (! is_string($id) || ! Tenant::isValidId($id)) {
            throw new TenantNotFoundException;
        }

        try {
            $tenant = $this->resolver->resolve($route);
        } catch (TenantCouldNotBeIdentifiedByPathException) {
            throw new TenantNotFoundException;
        }

        $this->tenancy->initialize($tenant);

        return $next($request);
    }
}
