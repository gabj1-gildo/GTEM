<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filas_espera', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->foreignId('linha_id')->constrained('linhas')->cascadeOnDelete();
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->string('turno', 20)->default('MANHA');
            $table->integer('ano_letivo')->default(2026);
            $table->integer('posicao')->default(1);
            $table->timestamp('data_solicitacao')->useCurrent();
            $table->timestamp('data_atendimento')->nullable();
            $table->string('status', 30)->default('AGUARDANDO'); // AGUARDANDO, ATENDIDO, CANCELADO
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index(['linha_id', 'status']);
            $table->index(['linha_id', 'ano_letivo', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filas_espera');
    }
};

