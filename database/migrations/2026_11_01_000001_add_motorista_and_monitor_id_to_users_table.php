<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('motorista_id')
                ->nullable()
                ->after('role')
                ->constrained('motoristas')
                ->nullOnDelete();

            $table->foreignId('monitor_id')
                ->nullable()
                ->after('motorista_id')
                ->constrained('monitores')
                ->nullOnDelete();

            $table->index('motorista_id');
            $table->index('monitor_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['motorista_id']);
            $table->dropForeign(['monitor_id']);
            $table->dropColumn(['motorista_id', 'monitor_id']);
        });
    }
};

