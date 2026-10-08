<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const STAFF_ROLES = ['Admin', 'Treasurer'];

    // GET /api/users: every login account
    public function index(Request $request)
    {
        $me = $request->user()->user_id;

        $users = User::with(['role', 'tenant', 'creator'])
            ->orderBy('role_id')
            ->orderBy('username')
            ->get()
            ->map(fn ($u) => [
                'user_id'         => $u->user_id,
                'username'        => $u->username,
                'email'           => $u->email,
                'role_name'       => $u->role?->role_name,
                'status'          => $u->status,
                'tenant_name'     => $u->tenant?->full_name,
                'tenant_status'   => $u->tenant?->status,
                'last_login'      => $u->last_login,
                'created_at'      => $u->created_at,
                'created_by_name' => $u->creator?->username,
                'is_self'         => $u->user_id === $me,
            ]);

        return response()->json(['data' => $users]);
    }

    // POST /api/users: create an Admin or Treasurer account
    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'email'    => 'nullable|email|max:100',
            'role'     => ['required', Rule::in(self::STAFF_ROLES)],
            'password' => 'required|string|min:8',
        ]);

        User::create([
            'role_id'       => $this->roleId($validated['role']),
            'username'      => $validated['username'],
            'email'         => $validated['email'] ?? null,
            'password_hash' => Hash::make($validated['password']),
            'is_approved'   => true,
            'status'        => 'Active',
            'created_by'    => $request->user()->user_id,
        ]);

        return response()->json([
            'message' => "{$validated['role']} account \"{$validated['username']}\" created.",
        ], 201);
    }

    // PUT /api/users/{id}: edit a staff account's username, email, or role
    public function update(Request $request, $id)
    {
        $user = User::with('role')->findOrFail($id);

        if (!in_array($user->role?->role_name, self::STAFF_ROLES, true)) {
            return response()->json(['message' => 'Tenant logins are edited from the Tenants page.'], 422);
        }

        $validated = $request->validate([
            'username' => [
                'required', 'string', 'max:50',
                Rule::unique('users', 'username')->ignore($user->user_id, 'user_id'),
            ],
            'email'    => 'nullable|email|max:100',
            'role'     => ['required', Rule::in(self::STAFF_ROLES)],
        ]);

        $changingRole = $validated['role'] !== $user->role->role_name;

        if ($changingRole && $user->user_id === $request->user()->user_id) {
            return response()->json(['message' => 'You cannot change your own role.'], 422);
        }

        if ($changingRole && $this->isLastActiveAdmin($user)) {
            return response()->json(['message' => 'This is the only active Admin. Create another Admin account before changing this role.'], 422);
        }

        $user->update([
            'username' => $validated['username'],
            'email'    => $validated['email'] ?? null,
            'role_id'  => $this->roleId($validated['role']),
        ]);

        // New permissions take effect at their next login
        if ($changingRole) {
            $user->tokens()->delete();
        }

        return response()->json(['message' => "Account \"{$user->username}\" updated."]);
    }

    // POST /api/users/{id}/lock
    public function lock(Request $request, $id)
    {
        $user = User::with('role')->findOrFail($id);

        if ($user->user_id === $request->user()->user_id) {
            return response()->json(['message' => 'You cannot lock your own account.'], 422);
        }

        if ($this->isLastActiveAdmin($user)) {
            return response()->json(['message' => 'This is the only active Admin account and cannot be locked.'], 422);
        }

        $user->update(['status' => 'Locked']);
        $user->tokens()->delete(); // log them out immediately

        return response()->json(['message' => "\"{$user->username}\" has been locked and logged out."]);
    }

    // POST /api/users/{id}/unlock
    public function unlock($id)
    {
        $user = User::with('tenant')->findOrFail($id);

        if ($user->tenant && $user->tenant->status !== 'Active') {
            return response()->json([
                'message' => "This login belongs to an inactive tenant. Reactivate {$user->tenant->full_name} from the Tenants page instead.",
            ], 422);
        }

        $user->update(['status' => 'Active']);

        return response()->json(['message' => "\"{$user->username}\" has been unlocked."]);
    }

    // POST /api/users/{id}/reset-password: generates a temporary password, shown once
    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->user_id === $request->user()->user_id) {
            return response()->json(['message' => 'Use Change Password to change your own password.'], 422);
        }

        $temporary = Str::password(10, symbols: false);

        $user->update(['password_hash' => Hash::make($temporary)]);
        $user->tokens()->delete(); // old password sessions end

        return response()->json([
            'message'            => "Password reset for \"{$user->username}\".",
            'username'           => $user->username,
            'temporary_password' => $temporary,
        ]);
    }

    private function roleId(string $roleName): int
    {
        return (int) Role::where('role_name', $roleName)->value('role_id');
    }

    // True if this user is the only remaining active Admin
    private function isLastActiveAdmin(User $user): bool
    {
        if ($user->role?->role_name !== 'Admin' || $user->status !== 'Active') {
            return false;
        }

        $activeAdmins = User::whereHas('role', fn ($q) => $q->where('role_name', 'Admin'))
            ->where('status', 'Active')
            ->count();

        return $activeAdmins <= 1;
    }
}