<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('open');
            $table->unsignedBigInteger('total_cents')->default(0);
            $table->timestamp('finalized_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
        });
        DB::statement("CREATE UNIQUE INDEX sales_single_open ON sales (status) WHERE status = 'open'");
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
