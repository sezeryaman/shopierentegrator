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
        Schema::table('barcodes', function (Blueprint $table) {
            // Stok alanlarını kaldır (eğer varsa)
            if (Schema::hasColumn('barcodes', 'total_stock_quantity')) {
                $table->dropColumn('total_stock_quantity');
            }
            if (Schema::hasColumn('barcodes', 'current_stock')) {
                $table->dropColumn('current_stock');
            }
            if (Schema::hasColumn('barcodes', 'stock_quantity')) {
                $table->dropColumn('stock_quantity');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barcodes', function (Blueprint $table) {
            // Geri alma işlemi - stok alanlarını geri ekle
            $table->integer('total_stock_quantity')->default(0);
        });
    }
};
