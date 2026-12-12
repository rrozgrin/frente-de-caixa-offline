<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_losses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->unsignedInteger('quantity');
            $table->string('reason', 500);
            $table->unsignedInteger('unit_sale_price_cents');
            $table->unsignedBigInteger('cost_cents');
            $table->timestamps();
        });
        Schema::create('stock_loss_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_loss_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_entry_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_cost_cents');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_loss_allocations');
        Schema::dropIfExists('stock_losses');
    }
};
