<?php

namespace App\Console\Commands;

use App\Models\Billing;
use App\Models\Setting;
use App\Models\Stall;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateMonthlyBillings extends Command
{
    protected $signature = 'billings:generate-monthly';
    protected $description = 'Generate this month\'s billing for every occupied stall with an active tenant';

    public function handle()
    {
        $now = Carbon::now();
        $billingPeriod = $now->format('F Y');
        // Due day from Settings: 0 = last day of the month, otherwise 1–28
        $dueDay = (int) Setting::read('due_day');
        $dueDate = $dueDay === 0
            ? $now->copy()->endOfMonth()->toDateString()
            : $now->copy()->day(min($dueDay, $now->daysInMonth))->toDateString();

        $stalls = Stall::where('status', 'Occupied')
            ->whereNotNull('tenant_id')
            ->whereHas('tenant', fn ($q) => $q->where('status', 'Active'))
            ->get();

        if ($stalls->isEmpty()) {
            $this->info('No billings generated. There are no occupied stalls with an active tenant.');
            return;
        }

        $created = 0;
        $skipped = 0;

        foreach ($stalls as $stall) {
            // One bill per stall per month: if the stall changed tenants mid-month,
            // the new tenant starts paying next month
            $alreadyBilled = Billing::where('stall_id', $stall->stall_id)
            ->where('billing_period', $billingPeriod)
            ->exists();

            Billing::create([
                'tenant_id'      => $stall->tenant_id,
                'stall_id'       => $stall->stall_id,
                'billing_period' => $billingPeriod,
                'amount_due'     => $stall->rental_rate,
                'penalty_amount' => 0,
                'due_date'       => $dueDate,
                'generated_date' => $now->toDateString(),
                'status'         => 'Pending',
            ]);

            $created++;
        }

        $message = "{$created} billing(s) generated for {$billingPeriod}.";
        if ($skipped > 0) {
            $message .= " {$skipped} stall(s) were already billed this month.";
        }

        $this->info($message);
    }
}