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
        Schema::create('internet_order_shippings', function (Blueprint $table) {
            $table->id();
            $table->string('order_id'); // Kendi sipariş ID'n
            $table->enum('status', ['shipped', 'notShipped'])->default('notShipped');
            $table->enum('method', ['standard', 'contracted'])->default('standard');
            $table->enum('type', ['firstShipment', 'secondShipment', 'returnShipment'])->default('firstShipment');
            $table->timestamp('date_created')->nullable();
            $table->timestamp('date_dispatched')->nullable();
            $table->string('company')->nullable();
            $table->string('code')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('tracking_url')->nullable();
            $table->string('size')->nullable();
            $table->string('size_unit')->nullable();
            $table->string('weight')->nullable();
            $table->string('weight_unit')->nullable();
            $table->string('cost')->nullable();
            $table->string('currency')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internet_order_shippings');
    }
}; 