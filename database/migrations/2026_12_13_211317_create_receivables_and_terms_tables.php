<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_method_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('days');
            $table->string('day_type');
            $table->timestamps();
        });
        foreach (['pix' => [0, 'calendar'], 'debit' => [1, 'business'], 'credit' => [30, 'calendar']] as $code => [$days, $type]) {
            $id = DB::table('payment_methods')->where('code', $code)->value('id');
            DB::table('receipt_terms')->insert(['payment_method_id' => $id, 'days' => $days, 'day_type' => $type, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_payment_id')->unique()->constrained()->restrictOnDelete();
            $table->date('due_on')->index();
            $table->date('received_on')->nullable();
            $table->string('settlement_type')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receivables');
        Schema::dropIfExists('receipt_terms');
    }
};
