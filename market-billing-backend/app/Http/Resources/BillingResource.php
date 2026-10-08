<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'billing_id'     => $this->billing_id,
            'tenant_id'      => $this->tenant_id,
            'tenant_name'    => $this->tenant?->full_name,
            'stall_id'       => $this->stall_id,
            'stall_number'   => $this->stall?->stall_number,
            'billing_period' => $this->billing_period,
            'amount_due'     => $this->amount_due,
            'penalty_amount' => $this->penalty_amount,
            'due_date'       => $this->due_date,
            'generated_date' => $this->generated_date,
            'status'         => $this->status,
        ];
    }
}