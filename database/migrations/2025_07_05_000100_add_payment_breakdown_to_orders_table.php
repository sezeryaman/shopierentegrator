<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'cash')) {
                $table->decimal('cash', 12, 2)->default(0)->after('total');
            }
            if (!Schema::hasColumn('orders', 'credit_card')) {
                $table->decimal('credit_card', 12, 2)->default(0)->after('cash');
            }
            if (!Schema::hasColumn('orders', 'bank_transfer')) {
                $table->decimal('bank_transfer', 12, 2)->default(0)->after('credit_card');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['cash', 'credit_card', 'bank_transfer']);
        });
    }
};


