<?php

namespace App\Billing;

use Illuminate\Support\ServiceProvider;

/**
 * The billing of a condominium: its expenses, the statements of its units, its funds, its budget and the closing
 * of a month.
 *
 * It has nothing to register yet: tenants:migrate reads its tables from the paths of config/tenancy.php.
 */
class BillingServiceProvider extends ServiceProvider {}
