<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responsaveis', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('cpf', 14)->nullable()->unique();
            $table->date('data_nascimento')->nullable();
            $table->string('codigo_acesso', 12)->nullable()->unique();
            $table->string('telefone_principal', 20);
            $table->string('telefone_secundario', 20)->nullable();
            $table->text('endereco_residencial');
            $table->string('bairro_comunidade', 100);
            $table->string('zona', 10)->default('RURAL'); // RURAL ou URBANA
            $table->integer('tentativas_falhas')->default(0);
            $table->timestamp('bloqueado_ate')->nullable();
            $table->timestamp('ultimo_acesso_em')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('bairro_comunidade');
            $table->index('zona');
            $table->index('codigo_acesso');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responsaveis');
    }
};

