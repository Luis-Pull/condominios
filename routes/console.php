<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The tokens are in the database of each tenant: without tenants:run the command fails, because the central one has none.
Schedule::command('tenants:run passport:purge')->daily();
