<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anos_letivos', function (Blueprint $table) {
            $table->id();
            $table->integer('ano')->unique();
            $table->string('nome', 100);
            $table->date('data_inicio');
            $table->date('data_fim');
            $table->integer('dias_letivos')->default(200);
            $table->boolean('ativo')->default(false);
            $table->boolean('permite_rematricula')->default(false);
            $table->string('status', 30)->default('ABERTO'); // PLANEJAMENTO, ABERTO, ENCERRADO
            $table->timestamps();

            $table->index('ano');
            $table->index('ativo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anos_letivos');
    }
};

