<?php

use Illuminate\Support\Facades\Schedule;

// Monthly invoices: every morning, bill leases whose billing day has come.
// Needs the server cron: * * * * * php /path/to/artisan schedule:run
Schedule::command('rentdesk:invoices')->dailyAt('06:00')->withoutOverlapping();
