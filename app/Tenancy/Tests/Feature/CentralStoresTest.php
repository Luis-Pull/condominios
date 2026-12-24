<?php

use App\Tenancy\Models\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Laravel\Pennant\Feature;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\artisan;

uses(InteractsWithTenants::class);

class RecordTenantJob implements ShouldQueue
{
    use Dispatchable;

    public static mixed $tenant = null;

    public function handle(): void
    {
        self::$tenant = tenant('id');
    }
}

it('keeps the cache and its locks in the central database inside a tenant', function () {
    config(['cache.default' => 'database']);

    $tenant = Tenant::factory()->create();
    // To create the tenant resolves the store in the central database: resolve it again inside the tenant.
    Cache::forgetDriver('database');

    $tenant->run(function (): void {
        Cache::put('key', 'value', 60);
        Cache::lock('lock', 60)->get();
    });

    expect(Cache::get('key'))->toBe('value')
        ->and(DB::table('cache')->count())->toBe(1)
        ->and(DB::table('cache_locks')->count())->toBe(1);
});

it('keeps the sessions in the central database inside a tenant', function () {
    // The tests use the driver "array": read the file as the application does, with "database".
    $driver = $_SERVER['SESSION_DRIVER'] ?? null;
    $_SERVER['SESSION_DRIVER'] = 'database';

    try {
        config(['session' => require config_path('session.php')]);
    } finally {
        if ($driver === null) {
            unset($_SERVER['SESSION_DRIVER']);
        } else {
            $_SERVER['SESSION_DRIVER'] = $driver;
        }
    }

    Tenant::factory()->create()->run(function (): void {
        Session::put('key', 'value');
        Session::save();
    });

    expect(config('session.driver'))->toBe('database')
        ->and(DB::table('sessions')->count())->toBe(1);
});

it('keeps the features in the central database inside a tenant', function () {
    config(['pennant.default' => 'database']);
    Feature::define('beta', false);

    Tenant::factory()->create()->run(fn () => Feature::for('scope-a')->activate('beta'));
    Feature::flushCache();

    expect(Feature::for('scope-a')->active('beta'))->toBeTrue()
        ->and(Feature::for('scope-b')->active('beta'))->toBeFalse();
});

it('queues a job of a tenant in the central database and runs it in that tenant', function () {
    config(['queue.default' => 'database']);
    RecordTenantJob::$tenant = null;
    $tenant = Tenant::factory()->create();

    $tenant->run(function (): void {
        RecordTenantJob::dispatch();
    });

    expect(DB::table('jobs')->count())->toBe(1);

    artisan('queue:work', ['--once' => true]);

    expect(RecordTenantJob::$tenant)->toBe($tenant->id)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(tenant())->toBeNull();
});
