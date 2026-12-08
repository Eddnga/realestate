<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Services\MaintenanceService;
use App\Support\CurrentAccount;
use Illuminate\Console\Command;

/** Closes repairs marked fixed that the tenant didn't answer within a few days. */
class CloseResolvedRepairs extends Command
{
    protected $signature = 'rentdesk:close-repairs';

    protected $description = 'Close fixed repairs the tenant has not answered';

    public function handle(CurrentAccount $current): int
    {
        $total = 0;

        Account::each(function (Account $account) use ($current, &$total) {
            $total += $current->runAs($account, fn () => app(MaintenanceService::class)->autoClose());
        });

        $this->info("{$total} repair(s) closed.");

        return self::SUCCESS;
    }
}
