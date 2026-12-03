<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('linhas', function (Blueprint $table) {
            $table->id();
            $table->string('nome'); // Ex: AARÃO REIS, PACO-PACO, PRATA
            $table->string('tipo_itinerario', 20)->default('RURAL'); // RURAL, URBANO, MISTO
            $table->string('turno', 20)->default('MANHA'); // MANHA, TARDE, NOITE, INTEGRAL
            $table->decimal('km_estimada', 8, 2)->nullable();
            $table->foreignId('veiculo_id')->nullable()->constrained('veiculos')->nullOnDelete();
            $table->foreignId('motorista_titular_id')->nullable()->constrained('motoristas')->nullOnDelete();
            $table->foreignId('monitor_titular_id')->nullable()->constrained('monitores')->nullOnDelete();
            $table->text('itinerario_fazendas_pontos')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nome');
            $table->index('turno');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linhas');
    }
};

