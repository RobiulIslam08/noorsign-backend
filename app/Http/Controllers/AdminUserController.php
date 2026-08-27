<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        /** @var Admin $actor */
        $actor = $request->user();

        $admins = $actor->visibleUsersQuery()->get();

        return response()->json([
            'success' => true,
            'admins' => $admins->map(fn (Admin $admin) => $admin->toApiArray($request))->values(),
        ]);
    }

    public function store(Request $request)
    {
        /** @var Admin $actor */
        $actor = $request->user();
        $allowedRoles = $actor->creatableRoles();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', 'unique:admins,username'],
            'email' => ['required', 'email', 'max:150', 'unique:admins,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $admin = new Admin;
        $admin->fill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'password' => $validated['password'],
        ]);

        if ($request->hasFile('photo')) {
            $admin->storePhoto($request->file('photo'));
        }

        $admin->save();

        return response()->json([
            'success' => true,
            'message' => 'User created successfully.',
            'admin' => $admin->fresh()->toApiArray($request),
        ], 201);
    }

    public function photo(Request $request, Admin $admin)
    {
        $disk = $admin->photoDisk();
        if (! $admin->photo || ! $disk || ! Storage::disk($disk)->exists($admin->photo)) {
            abort(404);
        }

        return Storage::disk($disk)->response($admin->photo, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function show(Request $request, Admin $admin)
    {
        $this->ensureCanManage($request, $admin);

        return response()->json([
            'success' => true,
            'admin' => $admin->toApiArray($request),
        ]);
    }

    public function update(Request $request, Admin $admin)
    {
        $this->ensureCanManage($request, $admin);

        /** @var Admin $actor */
        $actor = $request->user();
        $this->forgetEmptyPasswordFields($request);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['sometimes', Rule::in($actor->creatableRoles())],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (array_key_exists('name', $validated)) {
            $admin->name = $validated['name'];
        }

        if (array_key_exists('phone', $validated)) {
            $admin->phone = $validated['phone'];
        }

        if (array_key_exists('role', $validated) && $actor->canCreateRole($validated['role'])) {
            $admin->role = $validated['role'];
        }

        if (! empty($validated['password'])) {
            $admin->password = $validated['password'];
        }

        if ($request->hasFile('photo')) {
            $admin->storePhoto($request->file('photo'));
        }

        $admin->save();

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully.',
            'admin' => $admin->fresh()->toApiArray($request),
        ]);
    }

    public function destroy(Request $request, Admin $admin)
    {
        /** @var Admin $actor */
        $actor = $request->user();

        if ($actor->id === $admin->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete your own account.',
            ], 403);
        }

        if ($admin->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin cannot be deleted.',
            ], 403);
        }

        $this->ensureCanManage($request, $admin);

        $admin->deletePhotoFile();
        $admin->tokens()->delete();
        $admin->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully.',
        ]);
    }

    private function ensureCanManage(Request $request, Admin $admin): void
    {
        /** @var Admin $actor */
        $actor = $request->user();

        abort_unless($actor->canManage($admin), 403, 'This action is unauthorized.');
    }

    private function forgetEmptyPasswordFields(Request $request): void
    {
        foreach (['password', 'password_confirmation'] as $field) {
            if ($request->exists($field) && ! $request->filled($field)) {
                $request->request->remove($field);
            }
        }
    }
}
