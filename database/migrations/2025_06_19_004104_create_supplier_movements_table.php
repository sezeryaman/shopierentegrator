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
        Schema::create('supplier_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->onDelete('cascade');
            $table->foreignId('barcode_id')->constrained('barcodes')->onDelete('cascade');
            $table->integer('quantity'); // Stok giriş miktarı
            $table->decimal('unit_cost', 10, 2); // Birim alış fiyatı
            $table->decimal('total_cost', 10, 2); // Toplam alış fiyatı (quantity * unit_cost)
            $table->date('movement_date'); // İşlem tarihi
            $table->text('notes')->nullable(); // Notlar
            $table->timestamps();
            
            // Index'ler
            $table->index(['supplier_id', 'movement_date']);
            $table->index(['barcode_id', 'movement_date']);
            $table->index('movement_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_movements');
    }
};
