<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('linhas', function (Blueprint $table) {
            $table->integer('ano_letivo')->default(2026)->after('turno');
            $table->foreignId('linha_origem_id')->nullable()->after('observacoes')->constrained('linhas')->nullOnDelete();

            $table->index(['ano_letivo', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::table('linhas', function (Blueprint $table) {
            $table->dropForeign(['linha_origem_id']);
            $table->dropIndex(['ano_letivo', 'nome']);
            $table->dropColumn(['ano_letivo', 'linha_origem_id']);
        });
    }
};

