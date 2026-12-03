<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('linha_bairros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('linha_id')->constrained('linhas')->cascadeOnDelete();
            $table->foreignId('bairro_id')->constrained('bairros_comunidades')->cascadeOnDelete();
            $table->string('turno', 20)->default('AMBOS'); // MANHA, TARDE, INTEGRAL, AMBOS
            $table->string('sentido', 20)->default('AMBOS'); // IDA, VOLTA, AMBOS
            $table->timestamps();

            $table->unique(['linha_id', 'bairro_id', 'turno'], 'linha_bairro_turno_unique');
            $table->index(['bairro_id', 'turno']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linha_bairros');
    }
};

