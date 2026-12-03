<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motorista_afastamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motorista_id')->constrained('motoristas')->cascadeOnDelete();
            $table->string('tipo', 30)->default('FERIAS'); // FERIAS, ATESTADO, LICENCA, FOLGA, OUTRO
            $table->date('data_inicio');
            $table->date('data_fim');
            $table->text('motivo')->nullable();
            $table->timestamps();

            $table->index(['motorista_id', 'data_inicio', 'data_fim']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motorista_afastamentos');
    }
};

