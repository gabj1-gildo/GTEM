<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escolas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('codigo_inep', 20)->nullable();
            $table->string('rede', 30)->default('MUNICIPAL'); // MUNICIPAL, ESTADUAL, FEDERAL, FILANTROPICA
            $table->string('telefone', 30)->nullable();
            $table->string('turnos_atendidos', 100)->nullable();
            $table->json('turnos_disponiveis')->nullable();
            $table->text('series_atendidas')->nullable();
            $table->json('series_disponiveis')->nullable();
            $table->text('endereco')->nullable();
            $table->string('status', 20)->default('ATIVA');
            $table->timestamps();
            $table->softDeletes();

            $table->index('nome');
            $table->index('rede');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escolas');
    }
};

