<?php

namespace App\Registry;

use Illuminate\Support\ServiceProvider;

/**
 * The registry of a condominium: its buildings, units, common areas, people and roles.
 *
 * It has nothing to register yet: tenants:migrate reads its tables from the paths of config/tenancy.php.
 */
class RegistryServiceProvider extends ServiceProvider {}
