<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abastecimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('veiculo_id')->constrained('veiculos')->cascadeOnDelete();
            $table->foreignId('motorista_id')->nullable()->constrained('motoristas')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->date('data_abastecimento');
            $table->time('hora_abastecimento')->nullable();
            $table->integer('hodometro_km');

            $table->string('tipo_combustivel', 30)->default('DIESEL_S10'); // DIESEL_S10, DIESEL_S500, GASOLINA_COMUM, GASOLINA_ADITIVADA, ETANOL, ARLA_32
            $table->decimal('quantidade_litros', 8, 2);
            $table->decimal('valor_unitario', 8, 3);
            $table->decimal('valor_total', 10, 2);

            $table->string('posto_combustivel', 150);
            $table->string('numero_requisicao', 50)->nullable();
            $table->string('cupom_fiscal', 50)->nullable();
            $table->boolean('tanque_cheio')->default(true);

            $table->integer('km_rodados')->nullable();
            $table->decimal('consumo_medio_kml', 6, 2)->nullable();
            $table->text('observacoes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['veiculo_id', 'data_abastecimento']);
            $table->index('data_abastecimento');
            $table->index('hodometro_km');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abastecimentos');
    }
};

