<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoices') || ! Schema::hasTable('company_settings')) {
            return;
        }

        if (! Schema::hasColumn('invoices', 'seller_name')) {
            return;
        }

        $company = DB::table('company_settings')->orderBy('id')->first();
        if (! $company) {
            return;
        }

        $payload = array_filter([
            'seller_name' => $company->name ?? null,
            'seller_name_ar' => Schema::hasColumn('company_settings', 'name_ar') ? ($company->name_ar ?? null) : null,
            'seller_vat_number' => $company->vat_number ?? null,
            'seller_cr_number' => $company->cr_number ?? null,
            'seller_phone' => $company->phone ?? null,
            'seller_email' => $company->email ?? null,
            'seller_website' => $company->website ?? null,
            'seller_address' => $company->address ?? null,
            'seller_building_no' => Schema::hasColumn('invoices', 'seller_building_no') ? ($company->building_no ?? null) : null,
            'seller_street_name' => Schema::hasColumn('invoices', 'seller_street_name') ? ($company->street_name ?? null) : null,
            'seller_district_name' => Schema::hasColumn('invoices', 'seller_district_name') ? ($company->district_name ?? null) : null,
            'seller_city' => Schema::hasColumn('invoices', 'seller_city') ? ($company->city ?? null) : null,
            'seller_zip_code' => Schema::hasColumn('invoices', 'seller_zip_code') ? ($company->zip_code ?? null) : null,
        ], fn ($value) => $value !== null && $value !== '');

        if (! $payload) {
            return;
        }

        DB::table('invoices')
            ->where(function ($query) {
                $query->whereNull('seller_name')->orWhere('seller_name', '');
            })
            ->update($payload);
    }

    public function down(): void
    {
        // Snapshot backfill is not reversible without losing issued invoice identity.
    }
};
