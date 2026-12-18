<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hotel_vouchers')) {
            Schema::table('hotel_vouchers', function (Blueprint $table) {
                if (!Schema::hasColumn('hotel_vouchers', 'view_type')) {
                    $table->string('view_type')->nullable()->after('hotel_name');
                }
                if (!Schema::hasColumn('hotel_vouchers', 'vendor')) {
                    $table->string('vendor')->nullable()->after('hotel_confirmation');
                }
            });
        }

        if (Schema::hasTable('travel_groups')) {
            Schema::table('travel_groups', function (Blueprint $table) {
                if (!Schema::hasColumn('travel_groups', 'vendor')) {
                    $table->string('vendor')->nullable()->after('status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hotel_vouchers')) {
            Schema::table('hotel_vouchers', function (Blueprint $table) {
                $table->dropColumn(['view_type', 'vendor']);
            });
        }
        if (Schema::hasTable('travel_groups')) {
            Schema::table('travel_groups', function (Blueprint $table) {
                $table->dropColumn('vendor');
            });
        }
    }
};
