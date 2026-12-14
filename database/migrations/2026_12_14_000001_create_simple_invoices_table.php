<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('simple_invoices')) {
            Schema::create('simple_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('voucher_no', 50)->unique();
                $table->date('invoice_date');
                $table->string('account_name', 255);
                $table->text('description')->nullable();
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->decimal('receipt_amount', 15, 2)->default(0);
                $table->decimal('remaining_amount', 15, 2)->default(0);
                $table->string('payment_method', 100)->default('Cash');
                $table->string('reference_number', 150)->nullable();
                $table->string('status', 50)->default('Active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('simple_invoices');
    }
};
