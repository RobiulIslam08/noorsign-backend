<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanySettingController extends Controller
{
    public function show()
    {
        $companySetting = $this->firstOrCreateDefault();
        $companySetting->publishPublicFile();

        return response()->json([
            'success' => true,
            'settings' => $this->formatSetting($companySetting, request()),
        ]);
    }

    public function logo()
    {
        $companySetting = CompanySetting::query()->first();

        if (! $companySetting?->logo_path || ! Storage::disk('public')->exists($companySetting->logo_path)) {
            abort(404);
        }

        $companySetting->publishPublicFile();

        return Storage::disk('public')->response($companySetting->logo_path, null, [
            'Cache-Control' => 'public, max-age=86400',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function update(Request $request)
    {
        foreach (['email', 'website', 'name_ar'] as $field) {
            if ($request->exists($field) && ! $request->filled($field)) {
                $request->merge([$field => null]);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'vat_number' => ['nullable', 'string', 'max:100'],
            'cr_number' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'building_no' => ['nullable', 'string', 'max:50'],
            'street_name' => ['nullable', 'string', 'max:255'],
            'district_name' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,ico', 'max:2048'],
        ]);

        $companySetting = $this->firstOrCreateDefault();

        if ($request->hasFile('logo')) {
            $companySetting->storeLogo($request->file('logo'));
        }

        unset($validated['logo']);

        $companySetting->fill($validated);
        $companySetting->save();
        $companySetting->publishPublicFile();

        return response()->json([
            'success' => true,
            'message' => 'Company settings updated successfully.',
            'settings' => $this->formatSetting($companySetting, $request),
        ]);
    }

    private function formatSetting(CompanySetting $companySetting, Request $request): array
    {
        return [
            'name' => $companySetting->name,
            'name_ar' => $companySetting->name_ar,
            'logo_path' => $companySetting->logo_path,
            'logo_url' => $companySetting->logoUrl($request),
            'logo_updated_at' => $companySetting->updated_at?->timestamp,
            'vat_number' => $companySetting->vat_number,
            'cr_number' => $companySetting->cr_number,
            'email' => $companySetting->email,
            'website' => $companySetting->website,
            'phone' => $companySetting->phone,
            'building_no' => $companySetting->building_no,
            'street_name' => $companySetting->street_name,
            'district_name' => $companySetting->district_name,
            'city' => $companySetting->city,
            'zip_code' => $companySetting->zip_code,
            'address' => $companySetting->address,
        ];
    }

    private function firstOrCreateDefault(): CompanySetting
    {
        $companySetting = CompanySetting::query()->first();

        if ($companySetting) {
            return $companySetting;
        }

        return CompanySetting::create([
            'name' => 'Noor Sign',
            'name_ar' => '',
            'logo_path' => null,
            'vat_number' => '',
            'cr_number' => '',
            'email' => '',
            'website' => '',
            'phone' => '',
            'building_no' => '',
            'street_name' => '',
            'district_name' => '',
            'city' => '',
            'zip_code' => '',
            'address' => '',
        ]);
    }
}
