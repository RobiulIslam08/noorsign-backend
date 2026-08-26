<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'building_no')) {
                $table->string('building_no', 80)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('customers', 'street_name')) {
                $table->string('street_name', 255)->nullable()->after('building_no');
            }
            if (!Schema::hasColumn('customers', 'district_name')) {
                $table->string('district_name', 255)->nullable()->after('street_name');
            }
            if (!Schema::hasColumn('customers', 'cust_supp_id')) {
                $table->string('cust_supp_id', 80)->nullable()->after('cr_number');
            }
            if (!Schema::hasColumn('customers', 'quotation_no')) {
                $table->string('quotation_no', 120)->nullable()->after('cust_supp_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('customers', 'building_no') ? 'building_no' : null,
                Schema::hasColumn('customers', 'street_name') ? 'street_name' : null,
                Schema::hasColumn('customers', 'district_name') ? 'district_name' : null,
                Schema::hasColumn('customers', 'cust_supp_id') ? 'cust_supp_id' : null,
                Schema::hasColumn('customers', 'quotation_no') ? 'quotation_no' : null,
            ]));

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
