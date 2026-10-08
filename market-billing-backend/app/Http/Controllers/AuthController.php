<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::with('role')->where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password_hash)) {
            return response()->json(['message' => 'Invalid username or password.'], 422);
        }

        if ($user->status !== 'Active') {
            return response()->json(['message' => 'Your account is inactive or locked. Please contact the administrator.'], 403);
        }

        $user->forceFill(['last_login' => now()])->save();

        // Token expires after 12 hours
        $token = $user->createToken('auth', ['*'], now()->addHours(12))->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => [
                'user_id'   => $user->user_id,
                'username'  => $user->username,
                'email'     => $user->email,
                'role_id'   => $user->role_id,
                'role_name' => $user->role?->role_name,
                'tenant_id' => $user->tenant_id,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        // Revoke the token used for this request
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }

    // POST /api/auth/change-password: any logged-in user changes their own password
    public function changePassword(Request $request)
    {
    $validated = $request->validate([
        'current_password' => 'required|string',
        'new_password'     => 'required|string|min:8|confirmed|different:current_password',
        ], [
        'new_password.confirmed' => 'The new passwords do not match.',
        'new_password.different' => 'The new password must be different from your current one.',
        ]);

    $user = $request->user();

    if (!Hash::check($validated['current_password'], $user->password_hash)) {
        return response()->json(['message' => 'Your current password is incorrect.'], 422);
    }

    $user->update(['password_hash' => Hash::make($validated['new_password'])]);

    // Log out other devices, but keep this session
    $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

    return response()->json(['message' => 'Password changed. Any other devices have been logged out.']);
    }

}