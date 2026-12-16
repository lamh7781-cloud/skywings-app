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
        if (Schema::hasTable('bookings')) {
            return;
        }

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 32)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('flight_id')->constrained()->restrictOnDelete();
            $table->string('passenger_name', 191);
            $table->string('passenger_email', 191);
            $table->string('passenger_phone', 32);
            $table->text('passenger_id_card')->nullable();
            $table->enum('seat_class', ['economy', 'business']);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('total_price', 12, 2);
            $table->enum('payment_method', ['vnpay', 'momo', 'bank_transfer', 'card']);
            $table->enum('payment_status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->enum('booking_status', ['confirmed', 'cancelled'])->default('confirmed');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
