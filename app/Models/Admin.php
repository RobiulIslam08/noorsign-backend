<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasApiTokens, HasFactory;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF_MANAGER = 'staff_manager';

    public const MANAGEABLE_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_STAFF_MANAGER,
    ];

    protected $table = 'admins';

    protected $fillable = [
        'name',
        'username',
        'password',
        'email',
        'phone',
        'photo',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isStaffManager(): bool
    {
        return $this->role === self::ROLE_STAFF_MANAGER;
    }

    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin() || $this->isAdmin();
    }

    public function canUpdateCompanySettings(): bool
    {
        return $this->isSuperAdmin() || $this->isAdmin();
    }

    public function creatableRoles(): array
    {
        if ($this->isSuperAdmin()) {
            return self::MANAGEABLE_ROLES;
        }

        if ($this->isAdmin()) {
            return [self::ROLE_STAFF_MANAGER];
        }

        return [];
    }

    public function canCreateRole(?string $role): bool
    {
        return is_string($role) && in_array($role, $this->creatableRoles(), true);
    }

    public function canManage(Admin $target): bool
    {
        if ($target->id === $this->id || $target->isSuperAdmin()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return in_array($target->role, self::MANAGEABLE_ROLES, true);
        }

        if ($this->isAdmin()) {
            return $target->isStaffManager();
        }

        return false;
    }

    public function visibleUsersQuery(): Builder
    {
        if ($this->isSuperAdmin()) {
            return static::query()->orderBy('id');
        }

        if ($this->isAdmin()) {
            return static::query()
                ->where('role', self::ROLE_STAFF_MANAGER)
                ->orderBy('id');
        }

        return static::query()->whereRaw('1 = 0');
    }

    public function photoUrl(?Request $request = null): ?string
    {
        if (! $this->photo) {
            return null;
        }

        $base = $request
            ? rtrim($request->getSchemeAndHttpHost(), '/')
            : rtrim((string) config('app.url'), '/');

        return $base.'/storage/'.$this->photo;
    }

    public function storePhoto(UploadedFile $file): void
    {
        $this->deletePhotoFile();
        $this->photo = $file->store('admin-photos', 'public');
        $this->publishPublicFile($this->photo);
    }

    public function deletePhotoFile(): void
    {
        if (! $this->photo) {
            return;
        }

        Storage::disk('public')->delete($this->photo);

        $publicCopy = public_path('storage/'.$this->photo);
        if (is_file($publicCopy)) {
            @unlink($publicCopy);
        }
    }

    public function publishPublicFile(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $source = Storage::disk('public')->path($relativePath);
        if (! is_file($source)) {
            return;
        }

        $destination = public_path('storage/'.$relativePath);
        $directory = dirname($destination);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $sourceReal = realpath($source) ?: $source;
        $destinationReal = is_file($destination) ? (realpath($destination) ?: $destination) : $destination;

        if ($sourceReal !== $destinationReal) {
            copy($source, $destination);
        }
    }

    public function toApiArray(?Request $request = null): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'photo' => $this->photo,
            'photo_url' => $this->photoUrl($request),
            'role' => $this->role,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
