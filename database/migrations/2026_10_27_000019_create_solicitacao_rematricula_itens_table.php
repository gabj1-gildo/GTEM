<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitacao_rematricula_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitacao_rematricula_id')->constrained('solicitacoes_rematricula')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->string('turno', 20)->default('MANHA');
            $table->string('serie', 50)->nullable();
            $table->foreignId('linha_id')->nullable()->constrained('linhas')->nullOnDelete();
            $table->string('status', 30)->default('PENDENTE');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitacao_rematricula_itens');
    }
};

