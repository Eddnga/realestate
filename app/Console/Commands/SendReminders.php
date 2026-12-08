<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

/** Every morning: rent reminders before and after the due date, and late fees. */
class SendReminders extends Command
{
    protected $signature = 'rentdesk:reminders';

    protected $description = 'Send rent reminders and apply late fees';

    public function handle(ReminderService $reminders): int
    {
        $r = $reminders->runForAllAccounts();
        $this->info("{$r['reminders']} reminder(s) sent, {$r['late_fees']} late fee(s) added.");

        return self::SUCCESS;
    }
}
