<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private const PAYMENT_KEYS = ['gcash_number', 'gcash_name', 'maya_number', 'maya_name'];

    // GET /api/settings: Admin only
    public function index()
    {
        return response()->json(['data' => Setting::allValues()]);
    }

    // PUT /api/settings: Admin only
    public function update(Request $request)
    {
        // Accept numbers typed with dashes or spaces, e.g. 0992-393-5563
        $request->merge([
            'gcash_number' => preg_replace('/\D/', '', (string) $request->input('gcash_number')),
            'maya_number'  => preg_replace('/\D/', '', (string) $request->input('maya_number')),
        ]);

        $validated = $request->validate([
            'due_day'      => 'required|integer|between:0,28',
            'penalty_rate' => 'required|numeric|between:0,100',
            'gcash_number' => ['nullable', 'regex:/^09\d{9}$/'],
            'gcash_name'   => 'nullable|string|max:100',
            'maya_number'  => ['nullable', 'regex:/^09\d{9}$/'],
            'maya_name'    => 'nullable|string|max:100',
        ], [
            'gcash_number.regex' => 'GCash number must be an 11-digit mobile number starting with 09.',
            'maya_number.regex'  => 'Maya number must be an 11-digit mobile number starting with 09.',
        ]);

        Setting::write($validated);

        return response()->json([
            'message' => 'Settings saved.',
            'data'    => Setting::allValues(),
        ]);
    }

    // GET /api/payment-info: any logged-in user.
    // Only the GCash/Maya details, so tenants can't see other settings.
    public function paymentInfo()
    {
        $values = Setting::allValues();

        return response()->json([
            'data' => array_intersect_key($values, array_flip(self::PAYMENT_KEYS)),
        ]);
    }
}