<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alunos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('responsavel_id')->constrained('responsaveis')->cascadeOnDelete();
            $table->string('nome');
            $table->string('cpf', 14)->nullable()->unique();
            $table->date('data_nascimento');
            $table->string('sexo', 20)->nullable();
            $table->string('matricula_escolar', 50)->nullable();
            $table->string('cor_raca', 30)->nullable();
            $table->string('nome_mae', 255)->nullable();
            $table->string('nome_pai', 255)->nullable();
            $table->string('parentesco_responsavel', 50)->nullable(); // MAE, PAI, OUTRO
            $table->string('cep', 10)->nullable();
            $table->string('endereco', 255)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('complemento', 100)->nullable();
            $table->string('bairro', 100)->nullable();
            $table->string('cidade', 100)->default('Pirapora')->nullable();
            $table->string('telefone_contato', 20)->nullable();
            $table->string('telefone_contato_2', 20)->nullable();
            $table->boolean('necessidades_especiais')->default(false);
            $table->text('detalhes_medicos')->nullable();
            $table->string('status', 30)->default('ATIVO'); // ATIVO, EM_ESPERA, TRANSFERIDO, DESISTENTE, CANCELADO_15_FALTAS
            $table->timestamps();
            $table->softDeletes();

            $table->index('nome');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alunos');
    }
};

