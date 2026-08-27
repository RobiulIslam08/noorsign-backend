<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('company_settings', 'name_ar')) {
                $table->string('name_ar')->nullable()->after('name');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('invoices', 'customer_id')) {
                $table->foreignId('customer_id')->nullable()->after('invoice_number')->constrained('customers')->nullOnDelete();
            }
            if (! Schema::hasColumn('invoices', 'seller_name')) {
                $table->string('seller_name')->nullable()->after('currency');
            }
            if (! Schema::hasColumn('invoices', 'seller_name_ar')) {
                $table->string('seller_name_ar')->nullable()->after('seller_name');
            }
            if (! Schema::hasColumn('invoices', 'seller_vat_number')) {
                $table->string('seller_vat_number', 120)->nullable()->after('seller_name_ar');
            }
            if (! Schema::hasColumn('invoices', 'seller_cr_number')) {
                $table->string('seller_cr_number', 120)->nullable()->after('seller_vat_number');
            }
            if (! Schema::hasColumn('invoices', 'seller_phone')) {
                $table->string('seller_phone', 50)->nullable()->after('seller_cr_number');
            }
            if (! Schema::hasColumn('invoices', 'seller_email')) {
                $table->string('seller_email')->nullable()->after('seller_phone');
            }
            if (! Schema::hasColumn('invoices', 'seller_website')) {
                $table->string('seller_website')->nullable()->after('seller_email');
            }
            if (! Schema::hasColumn('invoices', 'seller_address')) {
                $table->text('seller_address')->nullable()->after('seller_website');
            }
            if (! Schema::hasColumn('invoices', 'seller_building_no')) {
                $table->string('seller_building_no', 50)->nullable()->after('seller_address');
            }
            if (! Schema::hasColumn('invoices', 'seller_street_name')) {
                $table->string('seller_street_name')->nullable()->after('seller_building_no');
            }
            if (! Schema::hasColumn('invoices', 'seller_district_name')) {
                $table->string('seller_district_name')->nullable()->after('seller_street_name');
            }
            if (! Schema::hasColumn('invoices', 'seller_city')) {
                $table->string('seller_city')->nullable()->after('seller_district_name');
            }
            if (! Schema::hasColumn('invoices', 'seller_zip_code')) {
                $table->string('seller_zip_code', 20)->nullable()->after('seller_city');
            }
            if (! Schema::hasColumn('invoices', 'created_by_name')) {
                $table->string('created_by_name')->nullable()->after('seller_zip_code');
            }
        });

        Schema::table('invoice_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('invoice_payments', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoice_payments', function (Blueprint $table) {
            if (Schema::hasColumn('invoice_payments', 'discount_amount')) {
                $table->dropColumn('discount_amount');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            $columns = [
                'created_by_name',
                'seller_zip_code',
                'seller_city',
                'seller_district_name',
                'seller_street_name',
                'seller_building_no',
                'seller_address',
                'seller_website',
                'seller_email',
                'seller_phone',
                'seller_cr_number',
                'seller_vat_number',
                'seller_name_ar',
                'seller_name',
            ];
            $existing = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn('invoices', $column)));
            if ($existing) {
                $table->dropColumn($existing);
            }
            if (Schema::hasColumn('invoices', 'customer_id')) {
                $table->dropConstrainedForeignId('customer_id');
            }
        });

        Schema::table('company_settings', function (Blueprint $table) {
            if (Schema::hasColumn('company_settings', 'name_ar')) {
                $table->dropColumn('name_ar');
            }
        });
    }
};
