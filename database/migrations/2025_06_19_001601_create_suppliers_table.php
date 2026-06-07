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
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Tedarikçi adı
            $table->string('contact_person')->nullable(); // İletişim kişisi
            $table->string('email')->nullable(); // E-posta
            $table->string('phone')->nullable(); // Telefon
            $table->text('address')->nullable(); // Adres
            $table->string('tax_number')->nullable(); // Vergi numarası
            $table->text('notes')->nullable(); // Notlar
            $table->timestamps();
            
            // Index'ler
            $table->index('name');
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
