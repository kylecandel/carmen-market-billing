<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'tenant_id'        => $this->tenant_id,
            'full_name'        => $this->full_name,
            'address'          => $this->address,
            'contact_number'   => $this->contact_number,
            'email'            => $this->email,
            'date_registered'  => $this->date_registered,
            'status'           => $this->status,
        ];
    }
}