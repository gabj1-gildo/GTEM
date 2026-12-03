<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name', 100);
            $table->string('action', 30); // CRIOU, ATUALIZOU, INATIVOU, DEFERIU, INDEFERIU, ALTEROU_LINHA, EXCLUIU
            $table->string('module', 50); // Estudantes, Rotas, Veículos, Manutenção, Rematrículas, Usuários, Anos Letivos
            $table->unsignedBigInteger('record_id')->nullable();
            $table->text('description');
            $table->json('snapshot_before')->nullable();
            $table->json('snapshot_after')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['module', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};

