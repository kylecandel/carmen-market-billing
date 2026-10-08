<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'payment_id'        => $this->payment_id,
            'billing_id'        => $this->billing_id,
            'tenant_name'       => $this->billing?->tenant?->full_name,
            'stall_number'      => $this->billing?->stall?->stall_number,
            'billing_period'    => $this->billing?->billing_period,
            'amount_paid'       => $this->amount_paid,
            'payment_date'      => $this->payment_date,
            'payment_method'    => $this->payment_method,
            'reference_number'  => $this->reference_number,
            'status'            => $this->status,
            'receipt_number'    => $this->receipt?->receipt_number,
            'processed_by_name' => $this->processedBy?->username,
        ];
    }
}