<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matriculas_transporte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->foreignId('linha_id')->constrained('linhas')->cascadeOnDelete();
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->integer('ano_letivo')->default(2026);
            $table->string('numero_termo_anual', 30); // Ex: 235/2026
            $table->string('turno', 20)->default('MANHA'); // MANHA, TARDE, INTEGRAL
            $table->string('serie', 50)->nullable();
            $table->string('ponto_embarque')->nullable();
            $table->string('status_vaga', 30)->default('ATIVA'); // ATIVA, FILA_ESPERA, CANCELADA, RENOVADA
            $table->date('data_inicio');
            $table->date('data_fim')->nullable();
            $table->string('termo_assinado_path')->nullable();
            $table->timestamp('termo_assinado_em')->nullable();
            $table->foreignId('termo_recebido_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['aluno_id', 'ano_letivo']);
            $table->index(['linha_id', 'status_vaga']);
            $table->unique(['aluno_id', 'ano_letivo', 'turno']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriculas_transporte');
    }
};

