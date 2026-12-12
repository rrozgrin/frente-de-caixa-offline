<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->renameColumn('category', 'notes');
        });
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('notes', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        throw new LogicException('A reversão pode perder observações ou violar a categoria obrigatória.');
    }
};
