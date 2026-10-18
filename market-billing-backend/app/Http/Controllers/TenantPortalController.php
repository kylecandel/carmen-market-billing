<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Payment;
use App\Models\Receipt;
use Illuminate\Http\Request;
use App\Models\TenantNotification;

class TenantPortalController extends Controller
{
    // GET /api/my/billings: billings of the logged-in tenant only
    public function billings(Request $request)
    {
        $tenantId = $request->user()->tenant_id;

        if (!$tenantId) {
            return response()->json(['data' => []]);
        }

        Billing::runAutomation();

        $billings = Billing::with('stall')
            ->withExists(['payments as has_pending_payment' => fn ($q) => $q->where('status', 'Pending')])
            ->where('tenant_id', $tenantId)
            ->orderByDesc('due_date')
            ->get()
            ->map(fn ($b) => [
                'billing_id'          => $b->billing_id,
                'billing_period'      => $b->billing_period,
                'stall_number'        => $b->stall?->stall_number,
                'amount_due'          => $b->amount_due,
                'penalty_amount'      => $b->penalty_amount ?? 0,
                'total_due'           => round((float) $b->amount_due + (float) $b->penalty_amount, 2),
                'due_date'            => $b->due_date,
                'status'              => $b->status,
                'has_pending_payment' => (bool) $b->has_pending_payment,
            ]);

        return response()->json(['data' => $billings]);
    }

    // POST /api/my/payments: tenant submits a GCash/Maya payment for their own billing
    public function submitPayment(Request $request)
    {
        $validated = $request->validate([
            'billing_id'       => 'required|string',
            'payment_method'   => 'required|in:GCash,Maya',
            'reference_number' => 'required|string|max:100|unique:payments,reference_number',
        ], [
            'reference_number.unique' => 'This reference number has already been submitted.',
        ]);

        $billing = Billing::where('billing_id', $validated['billing_id'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->first();

        if (!$billing) {
            return response()->json(['message' => 'Billing not found.'], 404);
        }

        if ($billing->status === 'Paid') {
            return response()->json(['message' => 'This billing is already paid.'], 422);
        }

        if ($billing->payments()->where('status', 'Pending')->exists()) {
            return response()->json(['message' => 'A payment for this billing is already awaiting verification.'], 422);
        }

        $payment = Payment::create([
            'billing_id'       => $billing->billing_id,
            'amount_paid'      => round((float) $billing->amount_due + (float) $billing->penalty_amount, 2),
            'payment_method'   => $validated['payment_method'],
            'reference_number' => $validated['reference_number'],
            'status'           => 'Pending',
        ]);

        return response()->json([
            'message'    => 'Payment submitted. Please wait for the Treasurer to verify it.',
            'payment_id' => $payment->payment_id,
        ], 201);
    }

    // GET /api/my/payments: payment history of the logged-in tenant
    public function payments(Request $request)
    {
        $tenantId = $request->user()->tenant_id;

        if (!$tenantId) {
            return response()->json(['data' => []]);
        }

        $payments = Payment::with(['billing.stall', 'receipt'])
            ->whereHas('billing', fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderByDesc('payment_date')
            ->get()
            ->map(fn ($p) => [
                'payment_id'       => $p->payment_id,
                'billing_period'   => $p->billing?->billing_period,
                'stall_number'     => $p->billing?->stall?->stall_number,
                'amount_paid'      => $p->amount_paid,
                'payment_method'   => $p->payment_method,
                'reference_number' => $p->reference_number,
                'payment_date'     => $p->payment_date,
                'status'           => $p->status,
                'receipt_number'   => $p->receipt?->receipt_number,
            ]);

        return response()->json(['data' => $payments]);
    }

    // GET /api/my/receipts/{paymentId}: receipt for the tenant's own verified payment
    public function receipt(Request $request, $paymentId)
    {
        $payment = Payment::where('payment_id', $paymentId)
            ->whereHas('billing', fn ($q) => $q->where('tenant_id', $request->user()->tenant_id))
            ->first();

        if (!$payment) {
            return response()->json(['message' => 'Payment not found.'], 404);
        }

        if ($payment->status !== 'Verified') {
            return response()->json(['message' => 'Your receipt will be available once your payment is verified.'], 422);
        }

        return response()->json(Receipt::issueFor($payment)->toDisplayArray());
    }

        // GET /api/my/notifications: the latest 30, plus how many are unread
    public function notifications(Request $request)
    {
        $tenantId = $request->user()->tenant_id;

        if (!$tenantId) {
            return response()->json(['data' => [], 'unread_count' => 0]);
        }

        return response()->json([
            'data' => TenantNotification::where('tenant_id', $tenantId)
                ->orderByDesc('notification_id')
                ->limit(30)
                ->get(['notification_id', 'type', 'title', 'message', 'read_at', 'created_at']),
            'unread_count' => TenantNotification::where('tenant_id', $tenantId)
                ->whereNull('read_at')
                ->count(),
        ]);
    }

    // POST /api/my/notifications/read: marks all as read
    public function markNotificationsRead(Request $request)
    {
        TenantNotification::where('tenant_id', $request->user()->tenant_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Notifications marked as read.']);
    }
}