<?php

namespace App\Console\Commands;

use App\Services\Billing\StripeSubscriptionSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('stripe:sync-subscriptions')]
#[Description('Refresh known local Stripe subscriptions from Stripe')]
class StripeSyncSubscriptions extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(StripeSubscriptionSyncService $sync): int
    {
        $count = $sync->syncKnownSubscriptions();
        $this->info("Synced {$count} Stripe subscriptions.");

        return self::SUCCESS;
    }
}
