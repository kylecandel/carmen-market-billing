<?php

namespace App\Console\Commands;

use App\Services\MonthlyBillingGenerator;
use Illuminate\Console\Command;

class GenerateMonthlyBillings extends Command
{
    protected $signature = 'billings:generate-monthly';
    protected $description = "Generate this month's billing for every occupied stall with an active tenant";

    public function handle()
    {
        $result = MonthlyBillingGenerator::generate();

        if ($result['created'] === 0 && $result['skipped'] === 0) {
            $this->info('No billings generated. There are no occupied stalls with an active tenant.');
            return;
        }

        $message = "{$result['created']} billing(s) generated for {$result['period']}.";
        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} stall(s) were already billed this month.";
        }

        $this->info($message);
    }
}