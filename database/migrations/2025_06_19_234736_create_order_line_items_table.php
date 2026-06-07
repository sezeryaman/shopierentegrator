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
        Schema::create('order_line_items', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to orders table
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            
            // Product information
            $table->string('product_id')->nullable(); // Shopier product ID
            $table->string('product_title');
            $table->enum('product_type', ['physical', 'digital'])->default('physical');
            
            // Selection/Variation information
            $table->string('selection_id')->nullable();
            $table->string('selection_title')->nullable();
            $table->string('variation_title')->nullable();
            
            // Options (JSON field to store multiple options)
            $table->json('options')->nullable();
            
            // Quantity and pricing
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->decimal('total', 10, 2);
            
            // Additional fields for store/internet orders
            $table->string('barcode')->nullable(); // For local products
            $table->string('supplier_id')->nullable(); // For local products
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_line_items');
    }
};
