<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories');
            $table->string('type')->default('ruangan');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('address');
            $table->string('city')->index();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('capacity')->nullable();
            $table->text('facilities')->nullable();
            $table->text('rules')->nullable();
            $table->text('cancellation_policy')->nullable();
            $table->string('whatsapp');
            $table->unsignedInteger('price_hour');
            $table->unsignedInteger('price_12h')->nullable();
            $table->unsignedInteger('price_day')->nullable();
            $table->time('open_time');
            $table->time('close_time');
            $table->string('status')->default('menunggu')->index();
            $table->text('rejection_note')->nullable();
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studios');
    }
};
