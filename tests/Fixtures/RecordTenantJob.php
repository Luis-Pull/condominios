<?php

namespace Tests\Fixtures;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * It is not in the test that uses it: the API documentation scans app/ and fails on a class that the autoloader cannot load.
 */
class RecordTenantJob implements ShouldQueue
{
    use Dispatchable;

    public static mixed $tenant = null;

    public function handle(): void
    {
        self::$tenant = tenant('id');
    }
}
