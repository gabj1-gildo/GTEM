<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('linha_escolas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('linha_id')->constrained('linhas')->cascadeOnDelete();
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['linha_id', 'escola_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linha_escolas');
    }
};

