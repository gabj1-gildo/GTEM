<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matriculas_transporte', function (Blueprint $table) {
            $table->string('identificador_matricula', 30)->nullable()->unique()->after('numero_termo_anual');
        });

        // 1. Padronizar códigos familiares para GTEM-0000 (estritamente 4 dígitos numéricos)
        $responsaveis = DB::table('responsaveis')->orderBy('id')->get();
        foreach ($responsaveis as $resp) {
            $novoCodigo = sprintf('GTEM-%04d', $resp->id);
            DB::table('responsaveis')
                ->where('id', $resp->id)
                ->update(['codigo_acesso' => $novoCodigo]);
        }

        // 2. Preencher identificador_matricula existente no padrão GTEM-0000/01, /02...
        $matriculas = DB::table('matriculas_transporte')
            ->join('alunos', 'alunos.id', '=', 'matriculas_transporte.aluno_id')
            ->join('responsaveis', 'responsaveis.id', '=', 'alunos.responsavel_id')
            ->select('matriculas_transporte.id', 'responsaveis.codigo_acesso', 'responsaveis.id as responsavel_id')
            ->orderBy('responsaveis.id')
            ->orderBy('matriculas_transporte.id')
            ->get();

        $seqPorResponsavel = [];
        foreach ($matriculas as $mat) {
            $respId = $mat->responsavel_id;
            if (!isset($seqPorResponsavel[$respId])) {
                $seqPorResponsavel[$respId] = 1;
            } else {
                $seqPorResponsavel[$respId]++;
            }

            $identificador = sprintf('%s/%02d', $mat->codigo_acesso, $seqPorResponsavel[$respId]);

            DB::table('matriculas_transporte')
                ->where('id', $mat->id)
                ->update(['identificador_matricula' => $identificador]);
        }
    }

    public function down(): void
    {
        Schema::table('matriculas_transporte', function (Blueprint $table) {
            $table->dropColumn('identificador_matricula');
        });
    }
};

