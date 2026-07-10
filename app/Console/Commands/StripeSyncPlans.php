<?php

namespace App\Console\Commands;

use App\Services\Billing\StripePlanSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('stripe:sync-plans')]
#[Description('Create or update Stripe products and prices for active non-custom plans')]
class StripeSyncPlans extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(StripePlanSyncService $sync): int
    {
        foreach ($sync->sync() as $message) {
            $this->info($message);
        }

        return self::SUCCESS;
    }
}
