<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('rental_period_id')->constrained('rental_periods')->restrictOnDelete();
            $table->decimal('price', 12, 2);
            $table->timestamps();

            $table->unique(['room_id', 'rental_period_id'], 'room_prices_room_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_prices');
    }
};
