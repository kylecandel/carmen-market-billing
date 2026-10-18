<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Penalty;
use Carbon\Carbon;

class PenaltyController extends Controller
{
    // GET /api/penalties: Admin and Treasurer. The late payment tracker.
    public function index()
    {
        Billing::runAutomation();

        $today = Carbon::today();

        $penalties = Penalty::with(['billing.tenant', 'billing.stall'])
            ->get()
            ->map(function ($p) use ($today) {
                $b = $p->billing;

                // Unpaid penalties keep counting; settled ones are frozen
                $daysLate = $p->status === 'Unpaid' && $b
                    ? Billing::daysLate($b->due_date, $today)
                    : (int) $p->days_late;

                return [
                    'penalty_id'     => $p->penalty_id,
                    'billing_id'     => $p->billing_id,
                    'tenant_name'    => $b?->tenant?->full_name,
                    'stall_number'   => $b?->stall?->stall_number,
                    'billing_period' => $b?->billing_period,
                    'due_date'       => $b?->due_date,
                    'amount_due'     => $b?->amount_due,
                    'penalty_amount' => $p->penalty_amount,
                    'days_late'      => $daysLate,
                    'status'         => $p->status,
                ];
            })
            // Unpaid first, then the most days late
            ->sortBy(fn ($p) => [$p['status'] === 'Unpaid' ? 0 : 1, -$p['days_late']])
            ->values();

        return response()->json(['data' => $penalties]);
    }
}