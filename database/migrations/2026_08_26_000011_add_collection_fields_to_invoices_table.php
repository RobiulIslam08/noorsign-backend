<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'reference_invoice_number')) {
                $table->string('reference_invoice_number', 120)->nullable()->after('invoice_number');
            }
            if (!Schema::hasColumn('invoices', 'document_type')) {
                $table->string('document_type', 40)->default('sale')->after('status');
            }
            if (!Schema::hasColumn('invoices', 'payment_method')) {
                $table->string('payment_method', 40)->nullable()->after('currency');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('invoices', 'reference_invoice_number') ? 'reference_invoice_number' : null,
                Schema::hasColumn('invoices', 'document_type') ? 'document_type' : null,
                Schema::hasColumn('invoices', 'payment_method') ? 'payment_method' : null,
            ]));

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
