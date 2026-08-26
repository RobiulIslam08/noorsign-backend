<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'customer_building_no')) {
                $table->string('customer_building_no', 80)->nullable()->after('customer_phone');
            }
            if (!Schema::hasColumn('invoices', 'customer_street_name')) {
                $table->string('customer_street_name', 255)->nullable()->after('customer_building_no');
            }
            if (!Schema::hasColumn('invoices', 'customer_district_name')) {
                $table->string('customer_district_name', 255)->nullable()->after('customer_street_name');
            }
            if (!Schema::hasColumn('invoices', 'customer_city')) {
                $table->string('customer_city', 120)->nullable()->after('customer_district_name');
            }
            if (!Schema::hasColumn('invoices', 'customer_postal_code')) {
                $table->string('customer_postal_code', 40)->nullable()->after('customer_city');
            }
            if (!Schema::hasColumn('invoices', 'customer_cust_supp_id')) {
                $table->string('customer_cust_supp_id', 80)->nullable()->after('customer_cr_number');
            }
            if (!Schema::hasColumn('invoices', 'customer_quotation_no')) {
                $table->string('customer_quotation_no', 120)->nullable()->after('customer_cust_supp_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('invoices', 'customer_building_no') ? 'customer_building_no' : null,
                Schema::hasColumn('invoices', 'customer_street_name') ? 'customer_street_name' : null,
                Schema::hasColumn('invoices', 'customer_district_name') ? 'customer_district_name' : null,
                Schema::hasColumn('invoices', 'customer_city') ? 'customer_city' : null,
                Schema::hasColumn('invoices', 'customer_postal_code') ? 'customer_postal_code' : null,
                Schema::hasColumn('invoices', 'customer_cust_supp_id') ? 'customer_cust_supp_id' : null,
                Schema::hasColumn('invoices', 'customer_quotation_no') ? 'customer_quotation_no' : null,
            ]));

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
