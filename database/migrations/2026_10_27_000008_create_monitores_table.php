<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitores', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('cpf', 14)->nullable()->unique();
            $table->string('matricula_funcional', 30)->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('status', 30)->default('ATIVO');
            $table->timestamps();
            $table->softDeletes();

            $table->index('nome');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitores');
    }
};

