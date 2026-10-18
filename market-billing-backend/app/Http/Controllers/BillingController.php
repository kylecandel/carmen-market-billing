<?php

namespace App\Http\Controllers;

use App\Http\Resources\BillingResource;
use App\Models\Billing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function index()
    {
        Billing::runAutomation();

        return BillingResource::collection(
            Billing::with(['tenant', 'stall'])->orderByDesc('due_date')->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        if ($error = $this->duplicateError($validated['stall_id'], $validated['billing_period'])) {
            return response()->json(['message' => $error], 422);
        }

        $validated['penalty_amount'] = $validated['penalty_amount'] ?? 0;
        $validated['generated_date'] = now()->toDateString();
        $validated['status'] = 'Pending';

        $billing = Billing::create($validated);
        \App\Services\TenantNotifier::billIssued($billing);
        Billing::runAutomation(); // in case the due date is already past

        return new BillingResource($billing->fresh(['tenant', 'stall']));
    }

    public function show($id)
    {
        return new BillingResource(Billing::with(['tenant', 'stall'])->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $billing = Billing::findOrFail($id);
        if ($billing->status === 'Paid') {
        return response()->json(['message' => 'Paid billings cannot be edited.'], 422);
        }
        $validated = $request->validate($this->rules());

        if ($error = $this->duplicateError($validated['stall_id'], $validated['billing_period'], $billing->billing_id)) {
            return response()->json(['message' => $error], 422);
        }

        $validated['penalty_amount'] = $validated['penalty_amount'] ?? 0;

        // Status is not editable here. It's controlled by payments and the overdue check.
        $billing->update($validated);
        $billing->syncStatus();

        return new BillingResource($billing->fresh(['tenant', 'stall']));
    }

    public function destroy($id)
{
    $billing = Billing::findOrFail($id);

    if ($billing->payments()->exists()) {
        return response()->json([
            'message' => 'This billing has payment records and cannot be deleted.',
        ], 422);
    }

    DB::transaction(function () use ($billing) {
        $billing->penalty()->delete();
        $billing->delete();
    });

    return response()->json(['message' => 'Billing deleted successfully']);
}

    private function rules(): array
    {
        return [
            'tenant_id'      => 'required|string|exists:tenants,tenant_id',
            'stall_id'       => 'required|integer|exists:stalls,stall_id',
            'billing_period' => 'required|string|max:50',
            'amount_due'     => 'required|numeric|min:0',
            'penalty_amount' => 'nullable|numeric|min:0',
            'due_date'       => 'required|date',
        ];
    }

    // One bill per stall per billing period
    private function duplicateError(int $stallId, string $period, ?string $ignoreBillingId = null): ?string
    {
        $exists = Billing::where('stall_id', $stallId)
            ->where('billing_period', $period)
            ->when($ignoreBillingId, fn ($q) => $q->where('billing_id', '!=', $ignoreBillingId))
            ->exists();

        return $exists ? "This stall already has a billing for {$period}." : null;
    }
}