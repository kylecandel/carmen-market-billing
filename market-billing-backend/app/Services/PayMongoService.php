<?php

namespace App\Services;

use App\Models\Billing;
use App\Models\OnlineCheckout;
use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayMongoService
{
    private const BASE_URL = 'https://api.paymongo.com';

    public function isConfigured(): bool
    {
        return filled(config('services.paymongo.secret_key'));
    }

    // Creates a PayMongo checkout page for a billing and returns its URL
    public function createCheckout(Billing $billing): string
    {
        $billing->loadMissing('stall');

        $penalty = (float) $billing->penalty_amount;
        $total = round((float) $billing->amount_due + $penalty, 2);
        $returnUrl = rtrim((string) config('services.paymongo.return_url'), '/');

        $label = "Stall {$billing->stall?->stall_number} rent for {$billing->billing_period}";
        if ($penalty > 0) {
            $label .= ' (includes ₱' . number_format($penalty, 2) . ' late penalty)';
        }

        $response = $this->client()->post('/v2/checkout_sessions', [
            'data' => [
                'attributes' => [
                    'line_items' => [[
                        'name'        => "Market stall rent — {$billing->billing_period}",
                        'description' => $label,
                        'amount'      => (int) round($total * 100), // PayMongo counts in centavos
                        'currency'    => 'PHP',
                        'quantity'    => 1,
                    ]],
                    'payment_method_types' => config('services.paymongo.methods'),
                    'description'          => "Carmen Public Market — {$label}",
                    'reference_number'     => (string) $billing->billing_id,
                    'metadata'             => ['billing_id' => (string) $billing->billing_id],
                    'success_url'          => "{$returnUrl}/tenant?checkout=success",
                    'cancel_url'           => "{$returnUrl}/tenant?checkout=cancelled",
                    'show_description'     => true,
                    'show_line_items'      => true,
                    'send_email_receipt'   => false,
                ],
            ],
        ]);

        $session = $this->unwrap($response, 'start the online payment');

        OnlineCheckout::create([
            'checkout_session_id' => $session['id'],
            'billing_id'          => $billing->billing_id,
            'tenant_id'           => $billing->tenant_id,
            'amount'              => $total,
            'status'              => 'Active',
        ]);

        return $session['attributes']['checkout_url'];
    }

    // Closes an unfinished checkout page on PayMongo (best effort)
    public function expireCheckout(string $sessionId): void
    {
        try {
            $this->client()->post("/v1/checkout_sessions/{$sessionId}/expire");
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // Asks PayMongo whether this checkout was paid. If it was, records the payment.
    // Returns true only when a payment was newly recorded.
    public function settle(OnlineCheckout $checkout): bool
    {
        if ($checkout->status !== 'Active') {
            return false;
        }

        $session = $this->unwrap(
            $this->client()->get("/v1/checkout_sessions/{$checkout->checkout_session_id}"),
            'check the online payment'
        );
        $attributes = $session['attributes'] ?? [];

        $paid = collect($attributes['payments'] ?? [])
            ->first(fn ($p) => ($p['attributes']['status'] ?? null) === 'paid');

        if (!$paid) {
            if (($attributes['status'] ?? null) === 'expired') {
                $checkout->update(['status' => 'Expired']);
            }
            return false;
        }

        return DB::transaction(function () use ($checkout, $attributes, $paid) {
            // Lock the row so two confirmations at the same moment can't record it twice
            $locked = OnlineCheckout::whereKey($checkout->checkout_session_id)->lockForUpdate()->first();
            if (!$locked || $locked->status !== 'Active') {
                return false;
            }

            $billing = Billing::whereKey($locked->billing_id)->lockForUpdate()->firstOrFail();
            $alreadyPaid = $billing->status === 'Paid';

            $methodUsed = $attributes['payment_method_used']
                ?? ($paid['attributes']['source']['type'] ?? 'gcash');
            $paidAt = $paid['attributes']['paid_at'] ?? null;

            $payment = Payment::create([
                'billing_id'       => $billing->billing_id,
                'amount_paid'      => ($paid['attributes']['amount'] ?? 0) / 100,
                'payment_date'     => $paidAt ? Carbon::createFromTimestamp($paidAt, config('app.timezone')) : now(),
                'payment_method'   => $methodUsed === 'paymaya' ? 'Maya' : 'GCash',
                'reference_number' => $paid['id'],
                // Paying a bill that's already paid needs a refund, so the Treasurer reviews it
                'status'           => $alreadyPaid ? 'Pending' : 'Verified',
            ]);

            $locked->update(['status' => 'Paid', 'payment_id' => (string) $payment->payment_id]);
            $billing->syncStatus();

            return true;
        });
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(self::BASE_URL)
            ->withBasicAuth((string) config('services.paymongo.secret_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    private function unwrap(Response $response, string $action): array
    {
        if ($response->successful()) {
            return $response->json('data') ?? [];
        }

        $detail = $response->json('errors.0.detail') ?? "HTTP {$response->status()}";
        throw new RuntimeException("PayMongo could not {$action}: {$detail}");
    }
}