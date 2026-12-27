<?php

namespace App\Tenancy\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Tenancy;
use Symfony\Component\HttpFoundation\Response;

/**
 * Global middleware: every request starts in the central database. A process that answers several
 * requests, like a long-lived server or a test, would give one the tenant of the previous.
 */
class EndTenancy
{
    public function __construct(private Tenancy $tenancy) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->tenancy->end();

        return $next($request);
    }
}
