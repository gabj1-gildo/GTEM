<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zoneamentos', function (Blueprint $table) {
            $table->id();
            $table->string('localidade_origem'); // Bairro ou Fazenda
            $table->string('turno', 20)->default('MANHA'); // MANHA, TARDE, INTEGRAL
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->foreignId('linha_id')->constrained('linhas')->cascadeOnDelete();
            $table->timestamps();

            $table->index('localidade_origem');
            $table->index('turno');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zoneamentos');
    }
};

