<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

/** Every night: trials and plans that ended move to grace, then read-only. */
class SweepSubscriptions extends Command
{
    protected $signature = 'rentdesk:subscriptions';

    protected $description = 'Move ended trials/plans to grace and expired grace to read-only';

    public function handle(SubscriptionService $subs): int
    {
        $this->info($subs->sweep().' account(s) changed.');

        return self::SUCCESS;
    }
}
