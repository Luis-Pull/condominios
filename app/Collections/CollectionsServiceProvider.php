<?php

namespace App\Collections;

use Illuminate\Support\ServiceProvider;

/**
 * The collection of what the units owe: the bank accounts, the payments, their receipts, the reminders and the
 * agreements.
 *
 * It has nothing to register yet: tenants:migrate reads its tables from the paths of config/tenancy.php.
 */
class CollectionsServiceProvider extends ServiceProvider {}
