<?php

use Illuminate\Support\Facades\Schedule;

// Monthly invoices: every morning, bill leases whose billing day has come.
// Needs the server cron: * * * * * php /path/to/artisan schedule:run
Schedule::command('rentdesk:invoices')->dailyAt('06:00')->withoutOverlapping();
Schedule::command('rentdesk:close-repairs')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('rentdesk:reminders')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('rentdesk:subscriptions')->dailyAt('00:30')->withoutOverlapping();
