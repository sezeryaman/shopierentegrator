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
        Schema::create('barcodes', function (Blueprint $table) {
            $table->id();
            $table->string('product_id')->nullable(); // Shopier API'den gelen ürün ID'si
            $table->enum('product_type', ['product', 'variant'])->default('product');
            $table->string('variation_id')->nullable(); // Varyant ID'si
            $table->string('barcode')->unique(); // Benzersiz barcode
            $table->timestamps();
            
            // Index'ler
            $table->index('product_id');
            $table->index('barcode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barcodes');
    }
};
