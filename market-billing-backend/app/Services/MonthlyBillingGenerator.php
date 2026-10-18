<?php

namespace App\Services;

use App\Models\Billing;
use App\Models\Setting;
use App\Models\Stall;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

class MonthlyBillingGenerator
{
    // Bills every occupied stall with an active tenant for the current month.
    // Returns ['period' => 'October 2026', 'created' => 3, 'skipped' => 2]
    public static function generate(): array
    {
        $now = now();
        $period = $now->format('F Y');
        $dueDate = static::dueDateFor($now);

        $stalls = Stall::where('status', 'Occupied')
            ->whereNotNull('tenant_id')
            ->whereHas('tenant', fn ($q) => $q->where('status', 'Active'))
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($stalls as $stall) {
            // One bill per stall per month
            $alreadyBilled = Billing::where('stall_id', $stall->stall_id)
                ->where('billing_period', $period)
                ->exists();

            if ($alreadyBilled) {
                $skipped++;
                continue;
            }

            try {
                $billing = Billing::create([
                    'tenant_id'      => $stall->tenant_id,
                    'stall_id'       => $stall->stall_id,
                    'billing_period' => $period,
                    'amount_due'     => $stall->rental_rate,
                    'penalty_amount' => 0,
                    'due_date'       => $dueDate,
                    'generated_date' => $now->toDateString(),
                    'status'         => 'Pending',
                ]);
                TenantNotifier::billIssued($billing);
                $created++;
            } catch (UniqueConstraintViolationException $e) {
                // Another request created this bill at the same moment
                $skipped++;
            }
        }

        Setting::write(['last_generated_period' => $period]);

        return ['period' => $period, 'created' => $created, 'skipped' => $skipped];
    }

    // Generates this month's bills once: the first time the system is used in a new month
    public static function ensureCurrentMonth(): ?array
    {
        if (Setting::read('last_generated_period') === now()->format('F Y')) {
            return null;
        }

        return static::generate();
    }

    // Due date from the Settings due day. If that day has already passed when the
    // bills are generated, tenants get until the end of the month instead.
    public static function dueDateFor(Carbon $date): string
    {
        $dueDay = (int) Setting::read('due_day');
        $endOfMonth = $date->copy()->endOfMonth()->startOfDay();

        $due = $dueDay === 0
            ? $endOfMonth
            : $date->copy()->day(min($dueDay, $date->daysInMonth))->startOfDay();

        if ($due->lt(now()->startOfDay())) {
            $due = $endOfMonth;
        }

        return $due->toDateString();
    }
}