<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('optimization_runs', function (Blueprint $table) {
            $table->id();
            $table->enum('status', ['running', 'completed', 'failed'])->default('running');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('total_scanned')->default(0);
            $table->unsignedInteger('total_synced')->default(0);
            $table->unsignedInteger('total_updated')->default(0);
            $table->unsignedInteger('total_barcodes_assigned')->default(0);
            $table->unsignedInteger('total_cleaned')->default(0);
            $table->enum('trigger_type', ['cron', 'manual'])->default('manual');
            $table->text('error_message')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('optimization_runs');
    }
};
