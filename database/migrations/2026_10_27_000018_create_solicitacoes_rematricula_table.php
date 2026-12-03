<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitacoes_rematricula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('responsavel_id')->constrained('responsaveis')->cascadeOnDelete();
            $table->string('protocolo', 40)->unique(); // Ex: REM-2026-0042
            $table->integer('ano_letivo_alvo')->default(2026);
            $table->string('comprovante_residencia_path')->nullable();
            $table->string('status', 30)->default('PENDENTE'); // PENDENTE, HOMOLOGADO, RECUSADO
            $table->foreignId('homologado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('homologado_em')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('protocolo');
            $table->index('ano_letivo_alvo');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitacoes_rematricula');
    }
};

