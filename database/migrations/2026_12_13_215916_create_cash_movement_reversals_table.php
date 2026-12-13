<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_movement_reversals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('original_movement_id')->unique()->constrained('cash_movements')->restrictOnDelete();
            $table->foreignId('reversal_movement_id')->unique()->constrained('cash_movements')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movement_reversals');
    }
};
