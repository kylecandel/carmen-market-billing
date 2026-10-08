<?php

namespace App\Http\Controllers;

use App\Models\Stall;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TenantAccountController extends Controller
{
    private const TENANT_ROLE_ID = 3;

    // GET /api/tenant-accounts: all tenants with their login account and stall(s)
    public function index()
    {
        $tenants = Tenant::with(['user', 'stalls.section'])
            ->orderBy('full_name')
            ->get()
            ->map(fn ($t) => [
                'tenant_id'       => $t->tenant_id,
                'full_name'       => $t->full_name,
                'address'         => $t->address,
                'contact_number'  => $t->contact_number,
                'email'           => $t->email,
                'status'          => $t->status,
                'date_registered' => $t->date_registered,
                'stalls'          => $t->stalls->pluck('stall_number')->implode(', '),
                'business_type'   => $t->stalls->pluck('section.name')->filter()->unique()->implode(', '),
                'user_id'         => $t->user?->user_id,
                'username'        => $t->user?->username,
                'user_status'     => $t->user?->status,
            ]);

        return response()->json(['data' => $tenants]);
    }

    // POST /api/tenant-accounts: create tenant + login account (+ optional stall)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name'      => 'required|string|max:100',
            'address'        => 'nullable|string',
            'contact_number' => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:100',
            'username'       => 'required|string|max:50|unique:users,username',
            'password'       => 'required|string|min:6',
            'stall_id'       => 'nullable|integer|exists:stalls,stall_id',
        ]);

        if (!empty($validated['stall_id'])) {
            $stall = Stall::find($validated['stall_id']);
            if ($stall->tenant_id) {
                return response()->json(['message' => "Stall {$stall->stall_number} is already assigned to another tenant."], 422);
            }
        }

        $tenant = DB::transaction(function () use ($validated, $request) {
            $tenant = Tenant::create([
                'full_name'       => $validated['full_name'],
                'address'         => $validated['address'] ?? null,
                'contact_number'  => $validated['contact_number'] ?? null,
                'email'           => $validated['email'] ?? null,
                'status'          => 'Active',
                'date_registered' => now()->toDateString(),
            ]);

            User::create([
                'role_id'       => self::TENANT_ROLE_ID,
                'tenant_id'     => $tenant->tenant_id,
                'username'      => $validated['username'],
                'password_hash' => Hash::make($validated['password']),
                'email'         => $validated['email'] ?? null,
                'is_approved'   => true,
                'status'        => 'Active',
                'created_by'    => $request->user()->user_id,
            ]);

            if (!empty($validated['stall_id'])) {
                Stall::where('stall_id', $validated['stall_id'])
                    ->update(['tenant_id' => $tenant->tenant_id, 'status' => 'Occupied']);
            }

            return $tenant;
        });

        return response()->json([
            'message'   => 'Tenant account created successfully!',
            'tenant_id' => $tenant->tenant_id,
        ], 201);
    }

    // PUT /api/tenant-accounts/{id}: update details and login
    public function update(Request $request, $id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);
        $user = $tenant->user;

        $validated = $request->validate([
            'full_name'      => 'required|string|max:100',
            'address'        => 'nullable|string',
            'contact_number' => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:100',
            'username'       => 'required|string|max:50|unique:users,username' . ($user ? ",{$user->user_id},user_id" : ''),
            // Password is required only if this tenant has no login yet
            'password'       => ($user ? 'nullable' : 'required') . '|string|min:6',
        ]);

        DB::transaction(function () use ($tenant, $user, $validated, $request) {
            $tenant->update([
                'full_name'      => $validated['full_name'],
                'address'        => $validated['address'] ?? null,
                'contact_number' => $validated['contact_number'] ?? null,
                'email'          => $validated['email'] ?? null,
            ]);

            if ($user) {
                $changes = [
                    'username' => $validated['username'],
                    'email'    => $validated['email'] ?? null,
                ];

                if (!empty($validated['password'])) {
                    $changes['password_hash'] = Hash::make($validated['password']);
                    $user->tokens()->delete(); // password changed: log out everywhere
                }

                $user->update($changes);
            } else {
                // Older tenant records were created without a login, so create one now
                User::create([
                    'role_id'       => self::TENANT_ROLE_ID,
                    'tenant_id'     => $tenant->tenant_id,
                    'username'      => $validated['username'],
                    'password_hash' => Hash::make($validated['password']),
                    'email'         => $validated['email'] ?? null,
                    'is_approved'   => true,
                    'status'        => $tenant->status === 'Active' ? 'Active' : 'Inactive',
                    'created_by'    => $request->user()->user_id,
                ]);
            }
        });

        return response()->json(['message' => 'Tenant account updated successfully!']);
    }

    // DELETE /api/tenant-accounts/{id}: only for tenants with no billing history
    public function destroy($id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);

        if ($tenant->billings()->exists()) {
            return response()->json([
                'message' => 'This tenant has billing records and cannot be deleted. Use Deactivate instead to keep their records.',
            ], 422);
        }

        DB::transaction(function () use ($tenant) {
            $this->releaseStalls($tenant);

            if ($tenant->user) {
                $tenant->user->tokens()->delete();
                $tenant->user->delete();
            }

            $tenant->delete();
        });

        return response()->json(['message' => 'Tenant deleted successfully.']);
    }

    // POST /api/tenant-accounts/{id}/deactivate
    public function deactivate($id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);

        DB::transaction(function () use ($tenant) {
            $tenant->update(['status' => 'Inactive']);
            $this->releaseStalls($tenant);

            if ($tenant->user) {
                $tenant->user->update(['status' => 'Inactive']);
                $tenant->user->tokens()->delete(); // log them out immediately
            }
        });

        return response()->json([
            'message' => "{$tenant->full_name} has been deactivated. Their stall is now vacant and they can no longer log in.",
        ]);
    }

    // POST /api/tenant-accounts/{id}/activate
    public function activate($id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);

        DB::transaction(function () use ($tenant) {
            $tenant->update(['status' => 'Active']);
            $tenant->user?->update(['status' => 'Active']);
        });

        return response()->json([
            'message' => "{$tenant->full_name} has been reactivated. Assign them a stall from the Stalls page.",
        ]);
    }

    private function releaseStalls(Tenant $tenant): void
    {
        Stall::where('tenant_id', $tenant->tenant_id)
            ->update(['tenant_id' => null, 'status' => 'Vacant']);
    }
}