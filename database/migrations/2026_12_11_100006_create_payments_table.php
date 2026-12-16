<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('order_id')->unique();
            $table->string('gateway')->default('midtrans');
            $table->string('payment_type')->default('qris');
            $table->text('qr_string')->nullable();
            $table->text('qr_url')->nullable();
            $table->string('transaction_id')->nullable();
            $table->unsignedInteger('gross_amount');
            $table->string('status')->default('pending')->index();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->longText('raw_notification')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
