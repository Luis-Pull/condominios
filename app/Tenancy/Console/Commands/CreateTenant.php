<?php

namespace App\Tenancy\Console\Commands;

use App\Tenancy\Exceptions\InvalidTenantIdException;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Stancl\Tenancy\Exceptions\TenantDatabaseAlreadyExistsException;

/**
 * Creates a tenant with its database. A failure leaves no tenant.
 */
class CreateTenant extends Command
{
    protected $signature = 'tenants:create
        {id : The id of the tenant, which names its path and its database, like acme}
        {name : The name of the tenant, like "Acme"}';

    protected $description = 'Create a tenant with its database';

    public function handle(): int
    {
        $id = $this->argument('id');
        $name = $this->argument('name');

        $validator = Validator::make(['name' => $name], ['name' => ['required', 'string', 'max:255']]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        if (! Tenant::isValidId($id)) {
            $this->error(InvalidTenantIdException::malformed($id)->getMessage());

            return self::FAILURE;
        }

        if (Tenant::query()->whereKey($id)->exists()) {
            $this->error("The tenant [{$id}] already exists.");

            return self::FAILURE;
        }

        try {
            Tenant::query()->create(['id' => $id, 'name' => $name]);
        } catch (InvalidTenantIdException|TenantDatabaseAlreadyExistsException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Tenant [{$id}] created.");

        return self::SUCCESS;
    }
}
