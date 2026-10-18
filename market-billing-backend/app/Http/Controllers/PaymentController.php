<?php

namespace App\Http\Controllers;

use App\Http\Resources\PaymentResource;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Services\TenantNotifier;

class PaymentController extends Controller
{
    private const RELATIONS = ['billing.tenant', 'billing.stall', 'receipt', 'processedBy'];

    public function index()
    {
        return PaymentResource::collection(
            Payment::with(self::RELATIONS)->orderByDesc('payment_date')->get()
        );
    }

    // POST /api/payments: Admin/Treasurer records a payment they already received.
    // Staff-recorded payments are verified immediately.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'billing_id'       => 'required|string|exists:billings,billing_id',
            'amount_paid'      => 'required|numeric|min:0.01',
            'payment_method'   => 'required|in:Cash,GCash,Maya,Bank Transfer',
            'payment_date'     => 'required|date|before_or_equal:today',
            'or_number'        => 'required_if:payment_method,Cash|nullable|string|max:50|unique:receipts,receipt_number',
            'reference_number' => 'required_unless:payment_method,Cash|nullable|string|max:100|unique:payments,reference_number',
        ], [
            'or_number.required_if'            => 'Enter the OR number from the official receipt you issued.',
            'or_number.unique'                 => 'This OR number has already been used.',
            'reference_number.required_unless' => 'Enter the reference number for this payment.',
            'reference_number.unique'          => 'This reference number has already been recorded.',
            'payment_date.before_or_equal'     => 'Payment date cannot be in the future.',
        ]);

        $billing = Billing::findOrFail($validated['billing_id']);
        $isCash = $validated['payment_method'] === 'Cash';

        // Keep the date chosen by staff, with the current time so same-day payments stay in order
        $paymentDate = Carbon::parse($validated['payment_date'])->setTimeFrom(now());

        // Paid on or before the due date but encoded late: no penalty
        $paidOnTime = $paymentDate->toDateString() <= $billing->due_date;
        $penalty = $paidOnTime ? 0.0 : (float) $billing->penalty_amount;

        if ($error = $this->paymentBlocker($billing, (float) $validated['amount_paid'], $penalty)) {
            return response()->json(['message' => $error], 422);
        }

        $payment = DB::transaction(function () use ($validated, $billing, $request, $isCash, $paymentDate, $paidOnTime) {
            if ($paidOnTime && (float) $billing->penalty_amount > 0) {
                $billing->update(['penalty_amount' => 0]);
            }

            $payment = Payment::create([
                'billing_id'       => $billing->billing_id,
                'amount_paid'      => $validated['amount_paid'],
                'payment_date'     => $paymentDate,
                'payment_method'   => $validated['payment_method'],
                'reference_number' => $isCash ? null : $validated['reference_number'],
                'status'           => 'Verified',
                'processed_by'     => $request->user()->user_id,
            ]);

            // Cash: the receipt number is the OR number on the paper receipt given to the tenant
            if ($isCash) {
                Receipt::create([
                    'payment_id'     => $payment->payment_id,
                    'receipt_number' => $validated['or_number'],
                    'issue_date'     => $paymentDate,
                    'total_amount'   => $payment->amount_paid,
                ]);
            }

            $billing->syncStatus();

            return $payment;
        });

        return new PaymentResource($payment->load(self::RELATIONS));
    }

    public function show($id)
    {
        return new PaymentResource(Payment::with(self::RELATIONS)->findOrFail($id));
    }

    // PUT /api/payments/{id}: verify, reject, or correct a payment
    // PUT /api/payments/{id}: verify, reject, or correct a payment
public function update(Request $request, $id)
{
    $payment = Payment::with('billing')->findOrFail($id);
    $oldStatus = $payment->status;

    $validated = $request->validate([
        'amount_paid'      => 'sometimes|numeric|min:0.01',
        'payment_method'   => 'sometimes|in:Cash,GCash,Maya,Bank Transfer',
        'reference_number' => 'nullable|string|max:100|unique:payments,reference_number,' . $payment->payment_id . ',payment_id',
        'status'           => 'sometimes|in:Pending,Verified,Failed',
    ], [
        'reference_number.unique' => 'This reference number has already been recorded.',
    ]);

    $newStatus = $validated['status'] ?? $oldStatus;

    // Block verifying a second payment for a billing that's already paid
    if ($newStatus === 'Verified' && $oldStatus !== 'Verified') {
        $alreadyPaid = $payment->billing->payments()
            ->where('status', 'Verified')
            ->where('payment_id', '!=', $payment->payment_id)
            ->exists();

        if ($alreadyPaid) {
            return response()->json(['message' => 'This billing has already been paid by another payment.'], 422);
        }
    }

    // Record who verified or rejected it
    if ($newStatus !== $oldStatus) {
        $validated['processed_by'] = $request->user()->user_id;
    }

    DB::transaction(function () use ($payment, $validated) {
        $payment->update($validated);
        $payment->billing->syncStatus();
    });

    // Let the tenant know their payment was rejected
    if ($newStatus === 'Failed' && $oldStatus !== 'Failed') {
        TenantNotifier::paymentRejected($payment->fresh('billing'));
    }

    return new PaymentResource($payment->fresh(self::RELATIONS));
}

    // DELETE /api/payments/{id}: only unverified payments without a receipt
    public function destroy($id)
    {
        $payment = Payment::with('billing')->findOrFail($id);

        if ($payment->status === 'Verified') {
            return response()->json(['message' => 'Verified payments cannot be deleted. Change its status to Failed if it was recorded by mistake.'], 422);
        }

        if (Receipt::where('payment_id', $payment->payment_id)->exists()) {
            return response()->json(['message' => 'This payment has an issued receipt and cannot be deleted.'], 422);
        }

        $billing = $payment->billing;

        DB::transaction(function () use ($payment, $billing) {
            $payment->delete();
            $billing?->syncStatus();
        });

        return response()->json(['message' => 'Payment deleted successfully']);
    }

    // Returns an error message if this billing can't accept a new payment, otherwise null
    private function paymentBlocker(Billing $billing, float $amount, float $penalty): ?string
    {
        if ($billing->status === 'Paid') {
            return 'This billing is already paid.';
        }

        if ($billing->payments()->where('status', 'Pending')->exists()) {
            return 'This billing has a payment awaiting verification. Verify or reject it first.';
        }

        $total = round((float) $billing->amount_due + $penalty, 2);

        if ($amount < $total) {
            return 'Amount paid is less than the total due of ₱' . number_format($total, 2) . '.';
        }

        return null;
    }
}