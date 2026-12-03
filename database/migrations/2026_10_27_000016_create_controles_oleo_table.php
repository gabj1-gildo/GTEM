<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controles_oleo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('veiculo_id')->unique()->constrained('veiculos')->cascadeOnDelete();
            $table->date('data_ultima_troca');
            $table->integer('km_ultima_troca');
            $table->integer('km_proxima_troca');
            $table->boolean('filtro_ar_trocado')->default(true);
            $table->boolean('filtro_combustivel_trocado')->default(true);
            $table->boolean('filtro_oleo_trocado')->default(true);
            $table->boolean('oleo_cambio_trocado')->default(false);
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('km_proxima_troca');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controles_oleo');
    }
};

