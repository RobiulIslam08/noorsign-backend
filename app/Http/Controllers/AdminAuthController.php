<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $admin = Admin::where('username', $credentials['username'])->first();

        if (! $admin || ! Hash::check($credentials['password'], $admin->password)) {
            throw ValidationException::withMessages([
                'username' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $admin->createToken('admin-portal')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'admin' => $admin->toApiArray($request),
        ]);
    }

    public function logout(Request $request)
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    public function me(Request $request)
    {
        /** @var Admin $admin */
        $admin = $request->user();

        return response()->json([
            'success' => true,
            'admin' => $admin->toApiArray($request),
        ]);
    }

    public function updateMe(Request $request)
    {
        /** @var Admin $admin */
        $admin = $request->user();

        $this->forgetEmptyPasswordFields($request);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => ['required_with:password', 'string'],
        ]);

        if ($request->filled('password')) {
            if (! Hash::check((string) $request->input('current_password'), $admin->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['The current password is incorrect.'],
                ]);
            }

            $admin->password = $validated['password'];
        }

        if (array_key_exists('name', $validated)) {
            $admin->name = $validated['name'];
        }

        if (array_key_exists('phone', $validated)) {
            $admin->phone = $validated['phone'];
        }

        if ($request->hasFile('photo')) {
            $admin->storePhoto($request->file('photo'));
        }

        $admin->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'admin' => $admin->fresh()->toApiArray($request),
        ]);
    }

    private function forgetEmptyPasswordFields(Request $request): void
    {
        foreach (['password', 'password_confirmation', 'current_password'] as $field) {
            if ($request->exists($field) && ! $request->filled($field)) {
                $request->request->remove($field);
            }
        }
    }
}
