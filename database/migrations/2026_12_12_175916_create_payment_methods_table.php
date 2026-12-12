<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedInteger('fee_basis_points')->default(0);
            $table->timestamps();
        });
        $now = now();
        foreach (['cash' => 'Dinheiro', 'pix' => 'PIX', 'debit' => 'Cartão de débito', 'credit' => 'Cartão de crédito'] as $code => $name) {
            DB::table('payment_methods')->insert(['code' => $code, 'name' => $name, 'fee_basis_points' => 0, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
