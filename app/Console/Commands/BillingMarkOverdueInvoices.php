<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:mark-overdue-invoices')]
#[Description('Mark open manual invoices overdue when their due date has passed')]
class BillingMarkOverdueInvoices extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = Invoice::query()
            ->where('provider', 'manual')
            ->whereIn('status', [Invoice::STATUS_OPEN, Invoice::STATUS_ISSUED])
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => Invoice::STATUS_OVERDUE]);

        $this->info("Marked {$count} manual invoices overdue.");

        return self::SUCCESS;
    }
}
