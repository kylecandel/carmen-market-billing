<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\OnlineCheckout;
use App\Services\PayMongoService;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use RuntimeException;
use Throwable;

class OnlinePaymentController extends Controller
{
    public function __construct(private PayMongoService $paymongo)
    {
    }

    // POST /api/my/checkout: tenant starts paying a bill through PayMongo
    public function start(Request $request)
    {
        if (!$this->paymongo->isConfigured()) {
            return response()->json([
                'message' => "Online payment is not set up yet. Please use the GCash or Maya reference option below, or pay at the Treasurer's Office.",
            ], 503);
        }

        $validated = $request->validate(['billing_id' => 'required|string']);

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

        try {
            // An earlier checkout for this bill may already be paid, or still open
            $earlier = OnlineCheckout::where('billing_id', $billing->billing_id)
                ->where('status', 'Active')
                ->get();

            foreach ($earlier as $old) {
                if ($this->paymongo->settle($old)) {
                    return response()->json([
                        'message' => 'Your earlier online payment for this bill went through. Refresh the page to see your receipt.',
                    ], 409);
                }

                // Close it so the same bill can't be paid twice
                $this->paymongo->expireCheckout($old->checkout_session_id);
                $old->update(['status' => 'Expired']);
            }

            return response()->json(['checkout_url' => $this->paymongo->createCheckout($billing)]);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    // POST /api/my/checkout/confirm: runs when the tenant returns from PayMongo
    public function confirmMine(Request $request)
    {
        return $this->settleAll(
            OnlineCheckout::where('tenant_id', $request->user()->tenant_id)
                ->where('status', 'Active')
                ->get()
        );
    }

    // POST /api/payments/sync-online: Admin/Treasurer catch payments whose tenant
    // closed the browser before being sent back
    public function syncAll()
    {
        return $this->settleAll(OnlineCheckout::where('status', 'Active')->get());
    }

    private function settleAll(Collection $checkouts)
    {
        if (!$this->paymongo->isConfigured()) {
            return response()->json(['message' => 'Online payment is not set up yet.', 'recorded' => 0], 503);
        }

        $recorded = 0;
        $failed = 0;

        foreach ($checkouts as $checkout) {
            try {
                if ($this->paymongo->settle($checkout)) {
                    $recorded++;
                }
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        }

        $message = $recorded > 0
            ? "{$recorded} online payment(s) recorded."
            : 'No new online payments found.';

        if ($failed > 0) {
            $message .= " {$failed} could not be checked. Try again in a moment.";
        }

        return response()->json(['message' => $message, 'recorded' => $recorded]);
    }

    private function failure(Throwable $e)
    {
    report($e);

    if ($e instanceof RuntimeException) {
        // PayMongo answered but rejected the request
        $message = $e->getMessage();
    } elseif ($e instanceof ConnectionException) {
        // The request never reached PayMongo (internet, firewall, or SSL certificate)
        $message = 'Could not reach PayMongo. Check the internet connection and try again.';
    } else {
        // A bug or setup problem on our side
        $message = 'Something went wrong starting the online payment. The details are in the Laravel log.';
    }

    return response()->json(['message' => $message], 502);
    }
}