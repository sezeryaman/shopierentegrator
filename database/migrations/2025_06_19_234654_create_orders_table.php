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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            
            // Order type: shopier, store, internet
            $table->enum('order_type', ['shopier', 'store', 'internet'])->default('store');
            
            // Shopier API fields
            $table->string('shopier_id')->nullable(); // Shopier API'den gelen ID
            $table->enum('status', ['fulfilled', 'unfulfilled'])->default('unfulfilled');
            $table->enum('payment_status', ['paid', 'unpaid'])->default('unpaid');
            $table->boolean('installments')->default(false);
            $table->timestamp('date_created')->nullable();
            $table->enum('currency', ['TRY', 'USD', 'EUR'])->default('TRY');
            $table->enum('payment_method', ['debitCard', 'creditCard', 'cash', 'bank_transfer'])->nullable();
            
            // Totals
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('shipping', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            
            // Customer Information
            $table->string('customer_first_name');
            $table->string('customer_last_name');
            $table->string('customer_national_id')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('customer_phone');
            $table->string('customer_company')->nullable();
            
            // Shipping Information
            $table->text('shipping_address');
            $table->string('shipping_district')->nullable();
            $table->string('shipping_city');
            $table->string('shipping_state')->nullable();
            $table->string('shipping_postcode')->nullable();
            $table->string('shipping_country')->default('Turkey');
            
            // Billing Information (optional)
            $table->string('billing_first_name')->nullable();
            $table->string('billing_last_name')->nullable();
            $table->string('billing_national_id')->nullable();
            $table->string('billing_email')->nullable();
            $table->string('billing_phone')->nullable();
            $table->string('billing_company')->nullable();
            $table->string('billing_tax_office')->nullable();
            $table->string('billing_tax_number')->nullable();
            $table->text('billing_address')->nullable();
            $table->string('billing_district')->nullable();
            $table->string('billing_city')->nullable();
            $table->string('billing_state')->nullable();
            $table->string('billing_postcode')->nullable();
            $table->string('billing_country')->nullable();
            
            // Order notes
            $table->text('note')->nullable();
            
            // Additional fields for store/internet orders
            $table->string('source')->nullable(); // 'facebook', 'instagram', 'website', 'store', etc.
            $table->string('sales_person')->nullable(); // Who made the sale
            $table->boolean('is_paid')->default(false); // For store orders
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
