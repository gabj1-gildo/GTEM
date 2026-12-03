<?php

namespace App\Console\Commands;

use App\Actions\Rematricula\GenerateGuardianAccessCodeAction;
use App\Models\Responsavel;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateGuardianCodesCommand extends Command
{
    protected $signature = 'gtem:generate-guardian-codes';
    protected $description = 'Gera códigos de acesso REM-XXXX e define data de nascimento padrão para responsáveis sem dados';

    public function handle(GenerateGuardianAccessCodeAction $action): int
    {
        $responsaveis = Responsavel::all();
        $this->info("Processando {$responsaveis->count()} responsáveis no sistema.");

        $bar = $this->output->createProgressBar($responsaveis->count());
        $bar->start();

        foreach ($responsaveis as $index => $responsavel) {
            $code = $responsavel->codigo_acesso ?? $action->execute();
            $dataNascimento = $responsavel->data_nascimento ?? Carbon::create(1985, 1, 1)->addDays(($index * 37) % 5000);
            
            // Se CPF for nulo, gera um CPF estruturado para o responsável
            $cpf = $responsavel->cpf;
            if (empty($cpf)) {
                $base = 100000000 + $responsavel->id * 2371;
                $cpf = str_pad((string)$base, 9, '0', STR_PAD_LEFT);
                $d1 = (int)substr($cpf, -2, 1);
                $d2 = (int)substr($cpf, -1);
                $cpf = $cpf . sprintf('%02d', ($d1 * 7 + $d2 * 3) % 90 + 10);
            }

            $responsavel->update([
                'cpf' => $cpf,
                'codigo_acesso' => $code,
                'data_nascimento' => $dataNascimento,
                'tentativas_falhas' => 0,
            ]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Todos os responsáveis agora possuem código de acesso único REM-XXXX e data de nascimento!');

        return Command::SUCCESS;
    }
}
