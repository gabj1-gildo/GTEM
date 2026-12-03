<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_frequencia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_transporte_id')->constrained('matriculas_transporte')->cascadeOnDelete();
            $table->date('data');
            $table->boolean('presente')->default(true);
            $table->string('justificativa')->nullable();
            $table->foreignId('monitor_id')->nullable()->constrained('monitores')->nullOnDelete();
            $table->timestamps();

            $table->unique(['matricula_transporte_id', 'data']);
            $table->index('data');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_frequencia');
    }
};

