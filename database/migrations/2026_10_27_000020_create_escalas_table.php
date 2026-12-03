<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escalas', function (Blueprint $table) {
            $table->id();
            $table->date('data');
            $table->foreignId('linha_id')->constrained('linhas')->cascadeOnDelete();
            $table->foreignId('veiculo_id')->constrained('veiculos')->cascadeOnDelete();
            $table->foreignId('motorista_id')->constrained('motoristas')->cascadeOnDelete();
            $table->boolean('is_substituto')->default(false);
            $table->foreignId('motorista_titular_id')->nullable()->constrained('motoristas')->nullOnDelete();
            $table->string('motivo_substituicao', 255)->nullable();
            $table->foreignId('monitor_id')->nullable()->constrained('monitores')->nullOnDelete();
            $table->string('turno', 20)->default('MANHA'); // MANHA, TARDE, NOITE, INTEGRAL
            $table->string('tipo_dia', 30)->default('DIA_UTIL'); // DIA_UTIL, SABADO_LETIVO, EVENTO
            $table->string('status', 30)->default('CONFIRMADA'); // CONFIRMADA, PENDENTE_SUBSTITUTO, CANCELADA
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->unique(['data', 'linha_id', 'turno']);
            $table->index('data');
            $table->index('status');
            $table->index('is_substituto');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escalas');
    }
};

