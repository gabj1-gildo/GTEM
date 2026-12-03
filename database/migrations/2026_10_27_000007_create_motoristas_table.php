<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motoristas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('cpf', 14)->unique();
            $table->date('data_nascimento')->nullable();
            $table->string('matricula_funcional', 30)->nullable();
            $table->string('numero_cnh', 30);
            $table->string('categoria_cnh', 5); // D, AD, AE
            $table->date('validade_cnh');
            $table->date('validade_curso_transporte_escolar')->nullable();
            $table->date('validade_curso_passageiros')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('status', 30)->default('ATIVO'); // ATIVO, AFASTADO, FERIAS, INATIVO
            $table->timestamps();
            $table->softDeletes();

            $table->index('cpf');
            $table->index('validade_cnh');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motoristas');
    }
};

