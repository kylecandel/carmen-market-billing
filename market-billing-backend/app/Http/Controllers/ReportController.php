<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\Stall;
use App\Models\Billing;
use App\Models\Payment;

class ReportController extends Controller
{
    public function summary()
    {
        Billing::markOverdue();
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