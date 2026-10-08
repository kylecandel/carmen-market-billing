<?php

namespace App\Http\Controllers;

use App\Http\Resources\StallResource;
use App\Models\Billing;
use App\Models\MarketSection;
use App\Models\Stall;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StallController extends Controller
{
    public function index()
    {
        return StallResource::collection(
            Stall::with(['tenant', 'section'])->orderBy('stall_number')->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(), $this->messages());
        $stall = Stall::create($this->prepare($validated));
        return new StallResource($stall->load(['tenant', 'section']));
    }

    public function show($id)
    {
        return new StallResource(Stall::with(['tenant', 'section'])->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $stall = Stall::findOrFail($id);
        $validated = $request->validate($this->rules($stall), $this->messages());
        $stall->update($this->prepare($validated));
        return new StallResource($stall->load(['tenant', 'section']));
    }

    public function destroy($id)
    {
        $stall = Stall::findOrFail($id);

        if (Billing::where('stall_id', $stall->stall_id)->exists()) {
            return response()->json([
                'message' => "Stall {$stall->stall_number} has billing records and cannot be deleted. Set its status to Maintenance instead.",
            ], 422);
        }

        $stall->delete();
        return response()->json(['message' => 'Stall deleted successfully']);
    }

    private function rules(?Stall $stall = null): array
    {
        return [
            'stall_number' => [
                'required', 'string', 'max:20',
                Rule::unique('stalls', 'stall_number')->ignore($stall?->stall_id, 'stall_id'),
            ],
            'section_id'   => 'required|integer|exists:market_sections,section_id',
            'area_sqm'     => 'required|numeric|min:0.01|max:10000',
            'location'     => 'nullable|string|max:100',
            // Only active tenants can be assigned a stall
            'tenant_id'    => [
                'nullable', 'string',
                Rule::exists('tenants', 'tenant_id')->where('status', 'Active'),
            ],
            'status'       => 'nullable|in:Occupied,Vacant,Maintenance',
        ];
    }

    private function messages(): array
    {
        return [
            'stall_number.unique' => 'This stall number already exists.',
            'section_id.required' => 'Please choose a section.',
            'area_sqm.required'   => 'Please enter the stall area in square meters.',
            'tenant_id.exists'    => 'The selected tenant is inactive or does not exist.',
        ];
    }

    // Calculates the rent and keeps the status consistent with the tenant
    private function prepare(array $data): array
    {
        $section = MarketSection::findOrFail($data['section_id']);
        $data['rental_rate'] = Stall::computeRent((float) $data['area_sqm'], (float) $section->rate_per_sqm);

        // Tenant assigned → Occupied. No tenant → Vacant, or Maintenance if chosen.
        if (!empty($data['tenant_id'])) {
            $data['status'] = 'Occupied';
        } else {
            $data['tenant_id'] = null;
            $data['status'] = ($data['status'] ?? null) === 'Maintenance' ? 'Maintenance' : 'Vacant';
        }

        return $data;
    }
}