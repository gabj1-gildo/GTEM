<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordens_manutencao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('veiculo_id')->constrained('veiculos')->cascadeOnDelete();
            $table->string('numero_ordem', 50)->nullable();
            $table->text('servico_executado');
            $table->string('tipo_manutencao', 30)->default('CORRETIVA'); // CORRETIVA, PREVENTIVA
            $table->string('fase', 30)->default('FINALIZADA'); // PENDENTE, EM_ANDAMENTO, FINALIZADA
            $table->string('oficina_fornecedor', 150); // Auto Car, Gilson, Central, etc.
            $table->date('data_servico');
            $table->integer('km_momento')->nullable();
            $table->decimal('valor_pecas', 10, 2)->default(0);
            $table->decimal('valor_servicos', 10, 2)->default(0);
            $table->decimal('valor_total', 10, 2)->default(0);
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('veiculo_id');
            $table->index('data_servico');
            $table->index('fase');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordens_manutencao');
    }
};

