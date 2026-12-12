<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->string('payment_method_name');
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('received_amount_cents')->nullable();
            $table->unsignedBigInteger('change_amount_cents')->nullable();
            $table->unsignedInteger('fee_basis_points');
            $table->unsignedBigInteger('fee_cents');
            $table->timestamps();
        });
        Schema::create('sale_item_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_entry_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_cost_cents');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_item_allocations');
        Schema::dropIfExists('sale_payments');
    }
};
