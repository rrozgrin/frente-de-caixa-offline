<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_payments', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable();
        });
        DB::statement('DROP INDEX expense_payments_expense_id_unique');
        DB::statement('CREATE UNIQUE INDEX expense_payments_one_active ON expense_payments (expense_id) WHERE voided_at IS NULL');
    }

    public function down(): void
    {
        throw new LogicException('A reversão pode perder histórico de pagamentos desfeitos.');
    }
};
