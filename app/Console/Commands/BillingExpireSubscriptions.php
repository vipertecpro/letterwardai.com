<?php

namespace App\Console\Commands;

use App\Models\CompanySubscription;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:expire-subscriptions')]
#[Description('Expire manual subscriptions and trials whose dates have passed')]
class BillingExpireSubscriptions extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiredPeriods = CompanySubscription::query()
            ->whereIn('status', [CompanySubscription::STATUS_ACTIVE, CompanySubscription::STATUS_TRIALING])
            ->whereNotNull('current_period_ends_at')
            ->where('current_period_ends_at', '<', now())
            ->update(['status' => CompanySubscription::STATUS_EXPIRED]);

        $expiredTrials = CompanySubscription::query()
            ->where('status', CompanySubscription::STATUS_TRIALING)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', now())
            ->update(['status' => CompanySubscription::STATUS_EXPIRED]);

        $this->info('Expired '.($expiredPeriods + $expiredTrials).' subscriptions.');

        return self::SUCCESS;
    }
}
