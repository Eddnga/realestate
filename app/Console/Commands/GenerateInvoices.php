<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;

/** Runs every morning: creates this month's invoice for every lease whose billing day has come. */
class GenerateInvoices extends Command
{
    protected $signature = 'rentdesk:invoices';

    protected $description = 'Create monthly invoices for leases whose billing day has arrived';

    public function handle(BillingService $billing): int
    {
        $n = $billing->generateDueForAllAccounts();
        $this->info("{$n} invoice(s) created.");

        return self::SUCCESS;
    }
}
