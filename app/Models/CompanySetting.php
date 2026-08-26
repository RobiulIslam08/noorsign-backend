<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CompanySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'logo_path',
        'vat_number',
        'cr_number',
        'email',
        'website',
        'phone',
        'building_no',
        'street_name',
        'district_name',
        'city',
        'zip_code',
        'address',
    ];

    public function storeLogo(UploadedFile $file): void
    {
        $this->deleteLogoFile();
        $this->logo_path = $file->store('company-logos', 'public');
        $this->publishPublicFile($this->logo_path);
    }

    public function deleteLogoFile(): void
    {
        if (! $this->logo_path) {
            return;
        }

        Storage::disk('public')->delete($this->logo_path);

        $publicCopy = public_path('storage/'.$this->logo_path);
        if (is_file($publicCopy)) {
            @unlink($publicCopy);
        }
    }

    public function publishPublicFile(?string $relativePath = null): void
    {
        $relativePath = $relativePath ?: $this->logo_path;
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

    public function logoUrl(?Request $request = null): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        $base = $request
            ? rtrim($request->getSchemeAndHttpHost(), '/')
            : rtrim((string) config('app.url'), '/');

        return $base.'/api/settings/company/logo';
    }
}
