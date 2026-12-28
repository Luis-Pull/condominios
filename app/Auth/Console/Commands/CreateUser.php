<?php

namespace App\Auth\Console\Commands;

use App\Auth\Models\User;
use App\Registry\Models\TenantRole;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first manager of a tenant: an account with the role of manager from today. A failure creates nothing.
 *
 * The password is asked for, and is not an argument: the history of the shell and the list of processes show those.
 */
class CreateUser extends Command
{
    protected $signature = 'users:create
        {tenant : The id of the tenant, like acme}
        {email : The email that the user logs in with, in lowercase}
        {name : The name of the user, like "Ana Pérez"}
        {--manager : Give the user the role of manager of the tenant. Required: no other user can be created yet}';

    protected $description = 'Create the first manager of a tenant, and ask for its password';

    public function handle(): int
    {
        if (! $this->option('manager')) {
            $this->error('Only the first manager of a tenant can be created: add the option --manager.');

            return self::FAILURE;
        }

        $tenant = Tenant::query()->find($this->argument('tenant'));

        if ($tenant === null) {
            $this->error("The tenant [{$this->argument('tenant')}] does not exist.");

            return self::FAILURE;
        }

        // Tenant::run() would stay in the tenant after an exception.
        tenancy()->initialize($tenant);

        try {
            return $this->createManager($tenant);
        } finally {
            tenancy()->end();
        }
    }

    private function createManager(Tenant $tenant): int
    {
        if ($this->hasManager()) {
            $this->error("The tenant [{$tenant->id}] already has a manager.");

            return self::FAILURE;
        }

        $account = ['email' => $this->argument('email'), 'name' => $this->argument('name')];

        // The login compares the email as it is stored, so there is only one way to write it. PostgreSQL rejects
        // a null byte, which the rule `email` accepts.
        if (! $this->validates($account, [
            'email' => ['required', 'string', 'email', 'not_regex:/[[:cntrl:]]/', 'lowercase', 'max:255'],
            'name'  => ['required', 'string', 'not_regex:/[[:cntrl:]]/', 'max:255'],
        ])) {
            return self::FAILURE;
        }

        if (User::query()->where('email', $account['email'])->exists()) {
            $this->error("The tenant [{$tenant->id}] already has a user with the email [{$account['email']}].");

            return self::FAILURE;
        }

        // Without the fallback, a terminal that cannot hide the password fails instead of showing it.
        $password = [
            'password'              => $this->secret('Password', false),
            'password_confirmation' => $this->secret('Repeat the password', false),
        ];

        if (! $this->validates($password, ['password' => ['required', 'string', 'confirmed', Password::defaults()]])) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($account, $password): void {
            User::query()->create([...$account, 'password' => $password['password']])
                ->tenantRoles()->create(['role' => TenantRole::ROLE_MANAGER, 'starts_on' => today()]);
        });

        $this->info("Manager [{$account['email']}] created in the tenant [{$tenant->id}].");

        return self::SUCCESS;
    }

    /**
     * Whether the tenant has a manager whose role has not ended. The role is valid on its last day.
     */
    private function hasManager(): bool
    {
        return TenantRole::query()
            ->where('role', TenantRole::ROLE_MANAGER)
            ->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))
            ->exists();
    }

    /**
     * Whether the data follows the rules. If it does not, show why.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, list<mixed>>  $rules
     */
    private function validates(array $data, array $rules): bool
    {
        $messages = Validator::make($data, $rules)->errors()->all();

        foreach ($messages as $message) {
            $this->error($message);
        }

        return $messages === [];
    }
}
