<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('veiculos', function (Blueprint $table) {
            $table->id();
            $table->string('e_contas', 30)->nullable(); // Código de patrimônio municipal
            $table->string('placa', 10)->unique();
            $table->string('renavam', 20)->nullable();
            $table->string('chassi', 30)->nullable();
            $table->string('marca', 50);
            $table->string('modelo', 80);
            $table->integer('ano_fabricacao');
            $table->string('cor', 30)->nullable();
            $table->string('tipo', 30)->default('ONIBUS'); // ONIBUS, MICROONIBUS, VAN, CAMINHAO, PASSEIO, MOTO
            $table->integer('capacidade_passageiros')->default(0);
            $table->integer('capacidade_tanque')->nullable();
            $table->string('frota', 20)->default('PROPRIA'); // PROPRIA ou TERCEIRIZADA
            $table->integer('km_inicial')->default(0);
            $table->integer('km_atual')->default(0);
            $table->integer('intervalo_km_troca_oleo')->default(10000);
            $table->integer('intervalo_meses_troca_oleo')->default(6);
            $table->boolean('seguro_ativo')->default(true);
            $table->string('seguradora', 100)->nullable();
            $table->string('apolice_seguro', 80)->nullable();
            $table->date('vencimento_seguro')->nullable();
            $table->boolean('autorizado_viagem')->default(false);
            $table->string('status', 30)->default('OPERACIONAL'); // OPERACIONAL, MANUTENCAO, INATIVO
            $table->timestamps();
            $table->softDeletes();

            $table->index('placa');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('veiculos');
    }
};

