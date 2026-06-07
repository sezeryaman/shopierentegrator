<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Customer fields - make nullable for store orders
            $table->string('customer_first_name')->nullable()->change();
            $table->string('customer_last_name')->nullable()->change();
            $table->string('customer_phone')->nullable()->change();
            
            // Shipping fields - make nullable for store orders
            $table->text('shipping_address')->nullable()->change();
            $table->string('shipping_city')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Revert customer fields to not nullable
            $table->string('customer_first_name')->nullable(false)->change();
            $table->string('customer_last_name')->nullable(false)->change();
            $table->string('customer_phone')->nullable(false)->change();
            
            // Revert shipping fields to not nullable
            $table->text('shipping_address')->nullable(false)->change();
            $table->string('shipping_city')->nullable(false)->change();
        });
    }
};
