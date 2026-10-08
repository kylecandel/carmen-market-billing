<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Receipt;

class ReceiptController extends Controller
{
    // GET /api/receipts/{paymentId}: Admin and Treasurer
    public function generate($paymentId)
    {
        $payment = Payment::findOrFail($paymentId);

        if ($payment->status !== 'Verified') {
            return response()->json(['message' => 'Receipts can only be issued for verified payments.'], 422);
        }

        return response()->json(Receipt::issueFor($payment)->toDisplayArray());
    }
}