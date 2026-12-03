<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bairros_comunidades', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->string('zona', 20)->default('URBANA'); // URBANA, RURAL
            $table->timestamps();

            $table->index('nome');
            $table->index('zona');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bairros_comunidades');
    }
};

