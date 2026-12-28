<?php

namespace App\Auth\Http\Middleware;

use App\Auth\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects a user that is not of the tenant of the path. It goes after the guard, in the group `tenant.api`.
 *
 * A token only exists in the database of its tenant, so the guard already rejects it in another one.
 * This check does not depend on that: it reads the `tenant_id` of the user.
 */
class EnsureUserOfTenant
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->tenant_id === tenant('id'), 403, 'The user is not of this tenant.');

        return $next($request);
    }
}
