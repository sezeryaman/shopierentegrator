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
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->string('shopier_id')->nullable()->comment('Shopier API refund ID');
            $table->string('type')->default('full')->comment('full, partial');
            $table->string('status')->default('pending')->comment('pending, failed, succeeded');
            $table->string('order_id')->comment('Related order ID');
            $table->string('order_type')->default('shopier')->comment('shopier, store, internet');
            $table->dateTime('date_created')->nullable();
            $table->dateTime('date_refunded')->nullable();
            $table->string('currency', 3)->default('TRY')->comment('TRY, USD, EUR');
            $table->decimal('total', 10, 2)->comment('Total refund amount');
            $table->text('note')->nullable()->comment('Seller note to buyer');
            $table->timestamps();
            
            $table->index(['shopier_id']);
            $table->index(['order_id', 'order_type']);
            $table->index(['status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
