<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number')->unique();
            $table->date('voucher_date');
            $table->string('guest_name');
            $table->integer('pax')->default(1);
            $table->string('whatsapp')->nullable();
            $table->string('city')->nullable();
            $table->string('hotel_name');
            $table->string('room_type')->nullable();
            $table->string('meal_plan')->nullable();
            $table->date('check_in_date')->nullable();
            $table->date('check_out_date')->nullable();
            $table->integer('nights')->nullable();
            $table->integer('rooms_count')->default(1);
            $table->string('hotel_confirmation')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_vouchers');
    }
};
