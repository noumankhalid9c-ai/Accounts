<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sync_queue')) {
            Schema::create('sync_queue', function (Blueprint $table) {
                $table->id();
                $table->string('table_name', 100)->index();
                $table->string('record_id', 100)->nullable()->index();
                $table->string('operation', 20)->default('upsert'); // upsert, delete
                $table->string('status', 20)->default('pending')->index(); // pending, synced, failed
                $table->unsignedInteger('attempts')->default(0);
                $table->text('last_error')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sync_runs')) {
            Schema::create('sync_runs', function (Blueprint $table) {
                $table->id();
                $table->string('direction', 30); // push, pull, full, backup
                $table->string('mode', 30)->default('local_backup'); // https_api, mysql_online, local_backup
                $table->string('status', 20)->default('success'); // success, failed, skipped
                $table->unsignedInteger('records_pushed')->default(0);
                $table->unsignedInteger('records_pulled')->default(0);
                $table->string('backup_file')->nullable();
                $table->text('message')->nullable();
                $table->unsignedBigInteger('triggered_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_runs');
        Schema::dropIfExists('sync_queue');
    }
};
