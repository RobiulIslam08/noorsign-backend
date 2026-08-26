<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 120)->unique();
            $table->string('customer_name')->nullable();
            $table->string('customer_company')->nullable();
            $table->string('customer_phone', 120)->nullable();
            $table->string('customer_email')->nullable();
            $table->string('customer_vat_number', 120)->nullable();
            $table->string('customer_cr_number', 120)->nullable();
            $table->text('customer_address')->nullable();
            $table->string('status', 60)->default('Pending');
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('currency', 20)->default('SAR');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
