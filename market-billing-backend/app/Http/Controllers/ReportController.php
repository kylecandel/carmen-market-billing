<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\Stall;
use App\Models\Billing;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // GET /api/reports?from=2026-10-01&to=2026-10-31: collection report for a period
public function range(Request $request)
{
    $validated = $request->validate([
        'from' => 'required|date',
        'to'   => 'required|date|after_or_equal:from',
    ]);

    Billing::runAutomation();

    $from = Carbon::parse($validated['from'])->startOfDay();
    $to = Carbon::parse($validated['to'])->endOfDay();
    $today = Carbon::today();

    // ---------- Collections: verified payments received in the period ----------
    $payments = Payment::with(['billing.tenant', 'billing.stall.section', 'receipt'])
        ->where('status', 'Verified')
        ->whereBetween('payment_date', [$from, $to])
        ->orderBy('payment_date')
        ->get();

    $amount = fn ($p) => (float) $p->amount_paid;

    $summarize = fn ($group, $label) => [
        'label' => $label,
        'count' => $group->count(),
        'total' => round($group->sum($amount), 2),
    ];

    $byMethod = $payments->groupBy('payment_method')
        ->map(fn ($group, $method) => $summarize($group, $method))
        ->sortByDesc('total')
        ->values();

    $bySection = $payments->groupBy(fn ($p) => $p->billing?->stall?->section?->name ?? 'No section')
        ->map(fn ($group, $section) => $summarize($group, $section))
        ->sortByDesc('total')
        ->values();

    $register = $payments->map(fn ($p) => [
        'payment_date'   => $p->payment_date,
        'tenant_name'    => $p->billing?->tenant?->full_name,
        'stall_number'   => $p->billing?->stall?->stall_number,
        'billing_period' => $p->billing?->billing_period,
        'payment_method' => $p->payment_method,
        // Cash shows the OR number; online payments show their reference number
        'reference'      => $p->payment_method === 'Cash' ? $p->receipt?->receipt_number : $p->reference_number,
        'amount_paid'    => $amount($p),
    ])->values();

    // ---------- Billings due in the period ----------
    $billings = Billing::with(['tenant', 'stall'])
        ->whereBetween('due_date', [$from->toDateString(), $to->toDateString()])
        ->orderBy('due_date')
        ->get();

    $billTotal = fn ($b) => (float) $b->amount_due + (float) $b->penalty_amount;

    $paid = $billings->where('status', 'Paid');
    $unpaid = $billings->where('status', '!=', 'Paid');
    $overdue = $billings->where('status', 'Overdue');

    $totalBilled = round($billings->sum($billTotal), 2);
    $paidTotal = round($paid->sum($billTotal), 2);

    $unpaidItems = $unpaid->map(fn ($b) => [
        'tenant_name'    => $b->tenant?->full_name,
        'stall_number'   => $b->stall?->stall_number,
        'billing_period' => $b->billing_period,
        'due_date'       => $b->due_date,
        'days_late'      => $b->status === 'Overdue' ? Billing::daysLate($b->due_date, $today) : 0,
        'amount_due'     => (float) $b->amount_due,
        'penalty_amount' => (float) $b->penalty_amount,
        'balance'        => $billTotal($b),
        'status'         => $b->status,
    ])->values();

    return response()->json([
        'from' => $from->toDateString(),
        'to'   => $to->toDateString(),
        'collections' => [
            'total'      => round($payments->sum($amount), 2),
            'count'      => $payments->count(),
            'by_method'  => $byMethod,
            'by_section' => $bySection,
            'register'   => $register,
        ],
        'billings' => [
            'count'           => $billings->count(),
            'total_billed'    => $totalBilled,
            'paid_count'      => $paid->count(),
            'paid_total'      => $paidTotal,
            'unpaid_count'    => $unpaid->count(),
            'unpaid_total'    => round($unpaid->sum($billTotal), 2),
            'overdue_count'   => $overdue->count(),
            'overdue_total'   => round($overdue->sum($billTotal), 2),
            // Share of the amount billed for this period that has been paid
            'collection_rate' => $totalBilled > 0 ? round($paidTotal / $totalBilled * 100, 1) : 0,
            'unpaid_items'    => $unpaidItems,
        ],
    ]);
}
    public function summary()
    {
        Billing::runAutomation();
        $totalTenants    = Tenant::count();
        $totalStalls     = Stall::count();
        $vacantStalls    = Stall::where('status', 'Vacant')->count();
        $occupiedStalls  = Stall::where('status', 'Occupied')->count();
        $totalBillings   = Billing::count();
        $pendingCount    = Billing::where('status', 'Pending')->count();
        $paidCount       = Billing::where('status', 'Paid')->count();
        $overdueCount    = Billing::where('status', 'Overdue')->count();
        $totalCollected  = Payment::where('status', 'Verified')->sum('amount_paid');
        $totalPending    = Billing::where('status', 'Pending')->sum('amount_due');
        $totalOverdue    = Billing::where('status', 'Overdue')->sum('amount_due');
        $totalPenalties  = Billing::sum('penalty_amount');
        

        $recentPayments = Payment::with(['billing.tenant', 'billing.stall'])
            ->orderByDesc('payment_date')
            ->limit(5)
            ->get()
            ->map(fn($p) => [
                'tenant_name'    => $p->billing?->tenant?->full_name,
                'stall_number'   => $p->billing?->stall?->stall_number,
                'billing_period' => $p->billing?->billing_period,
                'amount_paid'    => $p->amount_paid,
                'payment_method' => $p->payment_method,
                'status'         => $p->status,
            ]);

        $overdueList = Billing::with(['tenant', 'stall'])
            ->where('status', 'Overdue')
            ->get()
            ->map(fn($b) => [
                'tenant_name'    => $b->tenant?->full_name,
                'stall_number'   => $b->stall?->stall_number,
                'billing_period' => $b->billing_period,
                'amount_due'     => $b->amount_due,
                'penalty_amount' => $b->penalty_amount,
                'due_date'       => $b->due_date,
            ]);

        return response()->json([
            'tenants' => [
                'total' => $totalTenants,
            ],
            'stalls' => [
                'total'    => $totalStalls,
                'occupied' => $occupiedStalls,
                'vacant'   => $vacantStalls,
            ],
            'billings' => [
                'total'   => $totalBillings,
                'pending' => $pendingCount,
                'paid'    => $paidCount,
                'overdue' => $overdueCount,
            ],
            'financials' => [
                'total_collected' => $totalCollected,
                'total_pending'   => $totalPending,
                'total_overdue'   => $totalOverdue,
                'total_penalties' => $totalPenalties,
            ],
            'recent_payments'  => $recentPayments,
            'overdue_billings' => $overdueList,
        ]);
    }
}