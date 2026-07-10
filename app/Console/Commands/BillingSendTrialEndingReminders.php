<?php

namespace App\Console\Commands;

use App\Models\CompanySubscription;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:send-trial-ending-reminders')]
#[Description('Report trials ending soon so notifications can be sent when mail is configured')]
class BillingSendTrialEndingReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = CompanySubscription::query()
            ->where('status', CompanySubscription::STATUS_TRIALING)
            ->whereBetween('trial_ends_at', [now(), now()->addDays(3)])
            ->count();

        $this->info("Found {$count} trials ending within three days.");

        return self::SUCCESS;
    }
}
