<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Billing;
use Carbon\Carbon;

class CheckOverdueBillings extends Command
{
    protected $signature = 'billings:check-overdue';
    protected $description = 'Mark overdue billings and apply 25% penalty';

   public function handle()
{
    $count = Billing::markOverdue();
    $this->info("Done! {$count} billing(s) marked as overdue with 25% penalty.");
}
}