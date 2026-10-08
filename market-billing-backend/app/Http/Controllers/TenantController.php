<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Http\Resources\TenantResource;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    // GET all tenants
    public function index()
    {
        return TenantResource::collection(Tenant::all());
    }

    // POST create tenant
    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name'      => 'required|string|max:100',
            'address'        => 'nullable|string',
            'contact_number' => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:100',
            'status'         => 'in:Active,Inactive',
        ]);

        $tenant = Tenant::create($validated);
        return new TenantResource($tenant);
    }

    // GET single tenant
    public function show($id)
    {
        $tenant = Tenant::findOrFail($id);
        return new TenantResource($tenant);
    }

    // PUT update tenant
    public function update(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);

        $validated = $request->validate([
            'full_name'      => 'sometimes|string|max:100',
            'address'        => 'nullable|string',
            'contact_number' => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:100',
            'status'         => 'in:Active,Inactive',
        ]);

        $tenant->update($validated);
        return new TenantResource($tenant);
    }

    // DELETE tenant
    public function destroy($id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->delete();
        return response()->json(['message' => 'Tenant deleted successfully']);
    }
}