<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StallResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'stall_id'     => $this->stall_id,
            'stall_number' => $this->stall_number,
            'tenant_id'    => $this->tenant_id,
            'tenant_name'  => $this->tenant?->full_name,
            'section_id'   => $this->section_id,
            'section_name' => $this->section?->name,
            'rate_per_sqm' => $this->section?->rate_per_sqm,
            'area_sqm'     => $this->area_sqm,
            'location'     => $this->location,
            'rental_rate'  => $this->rental_rate,
            'status'       => $this->status,
        ];
    }
}