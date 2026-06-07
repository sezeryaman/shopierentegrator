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
        Schema::create('order_fulfillments', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to orders table
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            
            // Fulfillment information
            $table->enum('status', ['shipped', 'notShipped'])->default('notShipped');
            $table->enum('method', ['standard', 'contracted'])->default('standard');
            $table->enum('type', ['firstShipment', 'secondShipment', 'returnShipment'])->default('firstShipment');
            
            // Dates
            $table->timestamp('date_created')->nullable();
            $table->timestamp('date_dispatched')->nullable();
            
            // Shipping company information
            $table->enum('company', [
                'yurtici', 'mng', 'ptt', 'aras', 'surat', 'ups', 'fedex', 
                'dhl', 'tnt', 'pts', 'aramex', 'interGlobal', 'other'
            ])->nullable();
            
            // Shipping codes and tracking
            $table->string('code')->nullable(); // Generated shipping code
            $table->string('tracking_number')->nullable();
            $table->string('tracking_url')->nullable();
            
            // Package information
            $table->string('size')->nullable();
            $table->enum('size_unit', ['deci'])->nullable();
            $table->string('weight')->nullable();
            $table->enum('weight_unit', ['gram', 'kilogram'])->nullable();
            
            // Cost information
            $table->decimal('cost', 10, 2)->nullable();
            $table->enum('currency', ['TRY', 'USD', 'EUR'])->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_fulfillments');
    }
};
