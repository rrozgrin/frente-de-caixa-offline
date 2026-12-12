<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cash_sessions')) {
            Schema::create('cash_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('status')->default('open');
                $table->unsignedBigInteger('opening_cash_cents');
                $table->unsignedBigInteger('expected_cash_cents')->nullable();
                $table->unsignedBigInteger('counted_cash_cents')->nullable();
                $table->timestamp('opened_at');
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }
        DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS cash_sessions_single_open ON cash_sessions (status) WHERE status = 'open'");
        DB::statement('DROP INDEX IF EXISTS sales_single_open');
        if (! Schema::hasColumn('sales', 'cash_session_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->foreignId('cash_session_id')->nullable()->constrained()->restrictOnDelete();
            });
        }
        DB::statement("CREATE UNIQUE INDEX sales_single_open ON sales (status) WHERE status = 'open'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS sales_single_open');
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_session_id');
        });
        DB::statement("CREATE UNIQUE INDEX sales_single_open ON sales (status) WHERE status = 'open'");
        Schema::dropIfExists('cash_sessions');
    }
};
