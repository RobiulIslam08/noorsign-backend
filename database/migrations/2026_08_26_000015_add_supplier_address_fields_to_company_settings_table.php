<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->string('building_no', 50)->nullable()->after('phone');
            $table->string('street_name')->nullable()->after('building_no');
            $table->string('district_name')->nullable()->after('street_name');
            $table->string('city')->nullable()->after('district_name');
            $table->string('zip_code', 20)->nullable()->after('city');
        });

        DB::table('company_settings')
            ->where(function ($query) {
                $query->whereNull('street_name')->orWhere('street_name', '');
            })
            ->whereNotNull('address')
            ->where('address', '!=', '')
            ->update(['street_name' => DB::raw('address')]);
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'building_no',
                'street_name',
                'district_name',
                'city',
                'zip_code',
            ]);
        });
    }
};
