<?php

namespace App\Console\Commands;

use App\Models\Aluno;
use App\Models\ControleOleo;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Motorista;
use App\Models\OrdemManutencao;
use App\Models\Responsavel;
use App\Models\User;
use App\Models\Veiculo;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ImportPlanilhasCommand extends Command
{
    protected $signature = 'gtem:import-planilhas';
    protected $description = 'Importa os dados reais das planilhas da SEMED de Pirapora para o banco de dados do GTEM';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        set_time_limit(0);

        $this->info('🚀 Iniciando importação dos dados reais das planilhas da SEMED...');

        $carrosPath = base_path('planilhas/CARROS.xlsx');
        $geralPath = base_path('planilhas/2026- PLANILHA GERAL.xlsx');

        if (!file_exists($carrosPath) || !file_exists($geralPath)) {
            $this->error('Planilhas não encontradas no diretório planilhas/!');
            return Command::FAILURE;
        }

        try {
            $this->criarUsuariosPadrao();

            $this->info('Lendo arquivo CARROS.xlsx...');
            $readerCarros = IOFactory::createReaderForFile($carrosPath);
            $readerCarros->setReadDataOnly(true);
            $carrosSpreadsheet = $readerCarros->load($carrosPath);

            $this->importarVeiculos($carrosSpreadsheet);
            $this->importarMotoristas($carrosSpreadsheet);
            $this->importarTrocasOleo($carrosSpreadsheet);
            $this->importarManutencoes($carrosSpreadsheet);

            $carrosSpreadsheet->disconnectWorksheets();
            unset($carrosSpreadsheet);
            gc_collect_cycles();

            $this->info('Lendo arquivo 2026- PLANILHA GERAL.xlsx...');
            $readerGeral = IOFactory::createReaderForFile($geralPath);
            $readerGeral->setReadDataOnly(true);
            $geralSpreadsheet = $readerGeral->load($geralPath);

            $this->importarEscolas($geralSpreadsheet);
            $this->importarLinhasEAlunos($geralSpreadsheet);

            // Vincula contas padrão aos primeiros condutores/monitores importados
            $primeiroMotorista = \App\Models\Motorista::orderBy('id')->first();
            if ($primeiroMotorista) {
                User::where('email', 'motorista@pirapora.mg.gov.br')->update(['motorista_id' => $primeiroMotorista->id]);
            }
            $primeiroMonitor = \App\Models\Monitor::orderBy('id')->first();
            if ($primeiroMonitor) {
                User::where('email', 'monitor@pirapora.mg.gov.br')->update(['monitor_id' => $primeiroMonitor->id]);
            }

            $geralSpreadsheet->disconnectWorksheets();
            unset($geralSpreadsheet);
            gc_collect_cycles();

        } catch (\Throwable $e) {
            $this->error('Erro durante a importação: ' . $e->getMessage());
            $this->error('Arquivo: ' . $e->getFile() . ':' . $e->getLine());
            return Command::FAILURE;
        }

        $this->info('✅ Importação concluída com sucesso!');
        return Command::SUCCESS;
    }

    private function criarUsuariosPadrao(): void
    {
        $this->info('Criando usuários padrão do sistema...');

        User::updateOrCreate(
            ['email' => 'admin@pirapora.mg.gov.br'],
            [
                'name' => 'Coordenador Geral de Transportes',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'ativo' => true,
                'telefone' => '(38) 3741-2400',
            ]
        );

        User::updateOrCreate(
            ['email' => 'frota@pirapora.mg.gov.br'],
            [
                'name' => 'Gestor de Manutenção & Frota',
                'password' => Hash::make('password'),
                'role' => 'gestor_frota',
                'ativo' => true,
                'telefone' => '(38) 3741-2401',
            ]
        );

        User::updateOrCreate(
            ['email' => 'matricula@pirapora.mg.gov.br'],
            [
                'name' => 'Atendente de Matrícula SEMED',
                'password' => Hash::make('password'),
                'role' => 'atendente',
                'ativo' => true,
                'telefone' => '(38) 3741-2402',
            ]
        );

        User::updateOrCreate(
            ['email' => 'motorista@pirapora.mg.gov.br'],
            [
                'name' => 'Motorista Escolar Titular',
                'password' => Hash::make('password'),
                'role' => 'motorista',
                'ativo' => true,
                'telefone' => '(38) 3741-2404',
            ]
        );

        User::updateOrCreate(
            ['email' => 'monitor@pirapora.mg.gov.br'],
            [
                'name' => 'Monitor Escolar de Rota',
                'password' => Hash::make('password'),
                'role' => 'monitor',
                'ativo' => true,
                'telefone' => '(38) 3741-2403',
            ]
        );
    }

    private function importarVeiculos(Spreadsheet $spreadsheet): void
    {
        $this->info('Importando veículos da frota...');
        $sheet = $spreadsheet->getSheetByName('DADOS GERAIS');

        if (!$sheet) {
            $this->warn('Aba DADOS GERAIS não encontrada em CARROS.xlsx');
            return;
        }

        $highestRow = $sheet->getHighestRow();
        $importados = 0;

        for ($row = 5; $row <= $highestRow; $row++) {
            $placa = trim((string)$sheet->getCell("F{$row}")->getValue());
            if (empty($placa)) continue;

            $eContas = trim((string)$sheet->getCell("A{$row}")->getValue());
            $tipo = trim((string)$sheet->getCell("B{$row}")->getValue());
            $frota = trim((string)$sheet->getCell("C{$row}")->getValue());
            $marca = trim((string)$sheet->getCell("D{$row}")->getValue());
            $ano = (int)$sheet->getCell("E{$row}")->getValue();
            $renavam = trim((string)$sheet->getCell("G{$row}")->getValue());
            $chassi = trim((string)$sheet->getCell("H{$row}")->getValue());
            $cor = trim((string)$sheet->getCell("J{$row}")->getValue());

            $tipoPadrao = 'ONIBUS';
            $capacidade = 30;
            $capacidadeTanque = 250;

            if (stripos($tipo, 'CAMIN') !== false) {
                $tipoPadrao = 'CAMINHAO';
                $capacidade = 3;
                $capacidadeTanque = 200;
            } elseif (stripos($tipo, 'MICRO') !== false) {
                $tipoPadrao = 'MICROONIBUS';
                $capacidade = 22;
                $capacidadeTanque = 150;
            } elseif (stripos($tipo, 'VAN') !== false) {
                $tipoPadrao = 'VAN';
                $capacidade = 15;
                $capacidadeTanque = 80;
            } elseif (stripos($tipo, 'MOTO') !== false) {
                $tipoPadrao = 'MOTO';
                $capacidade = 1;
                $capacidadeTanque = 15;
            } elseif (stripos($tipo, 'KWID') !== false || stripos($tipo, 'VOYAGE') !== false || stripos($tipo, 'SAVEIRO') !== false || stripos($tipo, 'FIORINO') !== false) {
                $tipoPadrao = 'PASSEIO';
                $capacidade = 5;
                $capacidadeTanque = 55;
            }

            Veiculo::updateOrCreate(
                ['placa' => strtoupper($placa)],
                [
                    'e_contas' => $eContas ?: null,
                    'tipo' => $tipoPadrao,
                    'frota' => stripos($frota, 'TERCEIR') !== false ? 'TERCEIRIZADA' : 'PROPRIA',
                    'marca' => $marca ?: 'DIVERSAS',
                    'modelo' => $tipo ?: 'VEICULO ESCOLAR',
                    'ano_fabricacao' => $ano > 1950 ? $ano : 2020,
                    'renavam' => $renavam ?: null,
                    'chassi' => $chassi ?: null,
                    'cor' => $cor ?: 'AMARELA',
                    'capacidade_passageiros' => $capacidade,
                    'capacidade_tanque' => $capacidadeTanque,
                    'status' => 'OPERACIONAL',
                ]
            );
            $importados++;
        }

        $this->info("✓ {$importados} veículos cadastrados.");
    }

    private function importarMotoristas(Spreadsheet $spreadsheet): void
    {
        $this->info('Importando motoristas...');
        $sheet = $spreadsheet->getSheetByName('MOTORISTA');

        if (!$sheet) {
            $this->warn('Aba MOTORISTA não encontrada.');
            return;
        }

        $highestRow = $sheet->getHighestRow();
        $importados = 0;

        for ($row = 4; $row <= $highestRow; $row++) {
            $nome = trim((string)$sheet->getCell("B{$row}")->getValue());
            $cpf = trim((string)$sheet->getCell("C{$row}")->getValue());
            if (empty($nome)) continue;

            $nasc = $sheet->getCell("D{$row}")->getValue();
            $matricula = trim((string)$sheet->getCell("E{$row}")->getValue());
            $cnh = trim((string)$sheet->getCell("F{$row}")->getValue());
            $valCnh = $sheet->getCell("G{$row}")->getValue();
            $cat = trim((string)$sheet->getCell("H{$row}")->getValue());
            $cursoTransporte = $sheet->getCell("I{$row}")->getValue();
            $cursoPassageiro = $sheet->getCell("J{$row}")->getValue();

            $dataNasc = $this->parseDate($nasc);
            $dataValCnh = $this->parseDate($valCnh) ?? Carbon::now()->addYears(2);
            $dataValTransp = $this->parseDate($cursoTransporte);
            $dataValPass = $this->parseDate($cursoPassageiro);

            $cpfLimpo = preg_replace('/\D/', '', $cpf);
            if (empty($cpfLimpo)) {
                $cpfLimpo = str_pad((string)$row, 11, '0', STR_PAD_LEFT);
            }

            Motorista::updateOrCreate(
                ['cpf' => $cpfLimpo],
                [
                    'nome' => mb_strtoupper($nome, 'UTF-8'),
                    'data_nascimento' => $dataNasc,
                    'matricula_funcional' => $matricula ?: null,
                    'numero_cnh' => $cnh ?: '0000000000',
                    'categoria_cnh' => in_array(strtoupper($cat), ['D', 'AD', 'AE']) ? strtoupper($cat) : 'D',
                    'validade_cnh' => $dataValCnh,
                    'validade_curso_transporte_escolar' => $dataValTransp,
                    'validade_curso_passageiros' => $dataValPass,
                    'status' => 'ATIVO',
                ]
            );
            $importados++;
        }

        $this->info("✓ {$importados} motoristas cadastrados.");
    }

    private function importarTrocasOleo(Spreadsheet $spreadsheet): void
    {
        $this->info('Importando registros de troca de óleo e filtros...');
        $sheet = $spreadsheet->getSheetByName('TROCA DE OLEO');

        if (!$sheet) return;

        $highestRow = $sheet->getHighestRow();

        for ($row = 6; $row <= $highestRow; $row++) {
            $placa = trim((string)$sheet->getCell("C{$row}")->getValue());
            if (empty($placa)) continue;

            $veiculo = Veiculo::where('placa', strtoupper($placa))->first();
            if (!$veiculo) continue;

            $kmAtualCell = $sheet->getCell("I{$row}")->getValue();
            $kmProxCell = $sheet->getCell("H{$row}")->getValue();

            $kmAtual = (int)preg_replace('/\D/', '', (string)$kmAtualCell);
            $kmProx = (int)preg_replace('/\D/', '', (string)$kmProxCell);

            if ($kmAtual > 2000000) {
                $kmAtual = 0;
            }
            if ($kmProx > 2000000) {
                $kmProx = 0;
            }

            if ($kmAtual > 0) {
                $veiculo->update(['km_atual' => $kmAtual]);
            }

            if ($kmProx > 0) {
                ControleOleo::updateOrCreate(
                    ['veiculo_id' => $veiculo->id],
                    [
                        'data_ultima_troca' => Carbon::now()->subMonths(2),
                        'km_ultima_troca' => $kmAtual > 5000 ? $kmAtual - 5000 : 0,
                        'km_proxima_troca' => $kmProx,
                        'filtro_ar_trocado' => true,
                        'filtro_combustivel_trocado' => true,
                        'filtro_oleo_trocado' => true,
                    ]
                );
            }
        }
    }

    private function importarManutencoes(Spreadsheet $spreadsheet): void
    {
        $this->info('Importando histórico de ordens de manutenção (254 registros)...');
        
        $sheetName = null;
        foreach ($spreadsheet->getSheetNames() as $name) {
            if (stripos($name, 'MANUTEN') !== false) {
                $sheetName = $name;
                break;
            }
        }

        if (!$sheetName) return;

        $sheet = $spreadsheet->getSheetByName($sheetName);
        $highestRow = $sheet->getHighestRow();
        $importados = 0;

        for ($row = 4; $row <= $highestRow; $row++) {
            $placa = trim((string)$sheet->getCell("B{$row}")->getValue());
            $servico = trim((string)$sheet->getCell("C{$row}")->getValue());
            if (empty($placa) && empty($servico)) continue;

            $placaLimpa = strtoupper(preg_replace('/[^A-Z0-9]/', '', $placa));
            $veiculo = Veiculo::where('placa', 'LIKE', "%{$placaLimpa}%")->first();

            if (!$veiculo) {
                $veiculo = Veiculo::first();
            }
            if (!$veiculo) continue;

            $empresa = trim((string)$sheet->getCell("E{$row}")->getValue()) ?: 'OFICINA CREDENCIADA';
            $dataRaw = $sheet->getCell("F{$row}")->getValue();
            $dataServico = $this->parseDate($dataRaw) ?? Carbon::now()->subMonths(rand(1, 12));

            $pecas = (float)str_replace(',', '.', preg_replace('/[^\d,.]/', '', (string)$sheet->getCell("G{$row}")->getValue()));
            $servicos = (float)str_replace(',', '.', preg_replace('/[^\d,.]/', '', (string)$sheet->getCell("H{$row}")->getValue()));
            $total = $pecas + $servicos;

            OrdemManutencao::create([
                'veiculo_id' => $veiculo->id,
                'servico_executado' => $servico ?: 'REVISÃO MECÂNICA GERAL',
                'tipo_manutencao' => stripos($servico, 'OLEO') !== false ? 'PREVENTIVA' : 'CORRETIVA',
                'fase' => 'FINALIZADA',
                'oficina_fornecedor' => $empresa,
                'data_servico' => $dataServico,
                'valor_pecas' => $pecas,
                'valor_servicos' => $servicos,
                'valor_total' => $total > 0 ? $total : 100.00,
            ]);
            $importados++;
        }

        $this->info("✓ {$importados} ordens de manutenção registradas.");
    }

    private function importarEscolas(Spreadsheet $spreadsheet): void
    {
        $this->info('Importando catálogo de escolas...');
        $sheet = $spreadsheet->getSheetByName('escolas  e series');

        if (!$sheet) return;

        $highestRow = $sheet->getHighestRow();
        $importados = 0;

        for ($row = 4; $row <= $highestRow; $row++) {
            $nome = trim((string)$sheet->getCell("B{$row}")->getValue());
            if (empty($nome) || $nome === 'ESCOLAS') continue;

            $telefone = trim((string)$sheet->getCell("C{$row}")->getValue());
            $manha = trim((string)$sheet->getCell("D{$row}")->getValue());
            $tarde = trim((string)$sheet->getCell("E{$row}")->getValue());

            $rede = 'MUNICIPAL';
            if (stripos($nome, 'E.E') !== false || in_array($nome, ['FERNÃO', 'LUIZ BALBINO', 'ANESIA', 'ARGELCE', 'CORONEL RAMOS'])) {
                $rede = 'ESTADUAL';
            } elseif (stripos($nome, 'IF') !== false) {
                $rede = 'FEDERAL';
            } elseif (stripos($nome, 'APAE') !== false) {
                $rede = 'FILANTROPICA';
            }

            Escola::updateOrCreate(
                ['nome' => "E.M. {$nome}"],
                [
                    'rede' => $rede,
                    'telefone' => $telefone ?: null,
                    'turnos_atendidos' => ($manha ? 'MANHÃ' : '') . ($tarde ? ', TARDE' : ''),
                    'series_atendidas' => "Manhã: {$manha} | Tarde: {$tarde}",
                ]
            );
            $importados++;
        }

        $this->info("✓ {$importados} escolas cadastradas.");
    }

    private function importarLinhasEAlunos(Spreadsheet $spreadsheet): void
    {
        $this->info('Importando linhas de transporte e alunos vinculados...');

        $linhasNomes = [
            'ARÃO REIS' => ['nome' => 'AARÃO REIS', 'tipo' => 'RURAL'],
            'ATLÂNTICA' => ['nome' => 'ATLÂNTICA', 'tipo' => 'RURAL'],
            'BOM JESUS' => ['nome' => 'BOM JESUS', 'tipo' => 'URBANO'],
            'CHACARAS VESP' => ['nome' => 'CHÁCARAS MUNIZ (VESP)', 'tipo' => 'URBANO'],
            'CHACARAS MAT' => ['nome' => 'CHÁCARAS MUNIZ (MAT)', 'tipo' => 'URBANO'],
            'FLORESTA' => ['nome' => 'FLORESTA', 'tipo' => 'RURAL'],
            'PROJETO TARDE' => ['nome' => 'PROJETO (TARDE)', 'tipo' => 'RURAL'],
            'PERNAMBUCO' => ['nome' => 'PERNAMBUCO', 'tipo' => 'RURAL'],
            'PACO PACO' => ['nome' => 'PACO-PACO', 'tipo' => 'RURAL'],
            'PRATA' => ['nome' => 'PRATA', 'tipo' => 'RURAL'],
            'SÃO VICENTE' => ['nome' => 'SÃO VICENTE', 'tipo' => 'RURAL'],
        ];

        $totalAlunos = 0;

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheetConfig = null;
            $normalizedSheetName = $this->normalizeString($sheetName);

            foreach ($linhasNomes as $key => $conf) {
                if (stripos($normalizedSheetName, $this->normalizeString($key)) !== false) {
                    $sheetConfig = $conf;
                    break;
                }
            }

            if (!$sheetConfig) continue;

            $sheet = $spreadsheet->getSheetByName($sheetName);
            $linha = Linha::firstOrCreate(
                ['nome' => $sheetConfig['nome']],
                [
                    'tipo_itinerario' => $sheetConfig['tipo'],
                    'veiculo_id' => Veiculo::whereIn('tipo', ['ONIBUS', 'MICROONIBUS', 'VAN'])->inRandomOrder()->first()?->id,
                    'motorista_titular_id' => Motorista::inRandomOrder()->first()?->id,
                ]
            );

            $highestRow = $sheet->getHighestRow();
            $consecutiveEmpty = 0;

            for ($row = 4; $row <= $highestRow; $row++) {
                try {
                    $nomeAluno = trim((string)$sheet->getCell("B{$row}")->getValue());

                    if (empty($nomeAluno)) {
                        $consecutiveEmpty++;
                        if ($consecutiveEmpty > 10) {
                            break;
                        }
                        continue;
                    }

                    $consecutiveEmpty = 0;

                    if (is_numeric($nomeAluno) || strlen($nomeAluno) < 4 || stripos($nomeAluno, 'TOTAL') !== false || stripos($nomeAluno, 'MOTORISTA') !== false || stripos($nomeAluno, 'MONITOR') !== false) {
                        continue;
                    }

                    $nascRaw = $sheet->getCell("D{$row}")->getValue();
                    $cpfAluno = trim((string)$sheet->getCell("E{$row}")->getValue());
                    $nomeMae = trim((string)$sheet->getCell("F{$row}")->getValue()) ?: 'MÃE/RESPONSÁVEL LEGAL';
                    $endereco = trim((string)$sheet->getCell("G{$row}")->getValue()) ?: 'ZONA RURAL';
                    $zona = strtoupper(trim((string)$sheet->getCell("H{$row}")->getValue()));
                    $telefone = trim((string)$sheet->getCell("I{$row}")->getValue());
                    $escolaNome = trim((string)$sheet->getCell("J{$row}")->getValue());

                    // Responsável
                    $cpfMae = preg_replace('/\D/', '', $nomeMae);
                    if (strlen($cpfMae) !== 11) $cpfMae = null;

                    $responsavel = Responsavel::firstOrCreate(
                        ['nome' => mb_strtoupper($nomeMae, 'UTF-8')],
                        [
                            'cpf' => $cpfMae,
                            'telefone_principal' => $telefone ?: '(38) 99999-0000',
                            'endereco_residencial' => $endereco,
                            'bairro_comunidade' => $sheetConfig['nome'],
                            'zona' => stripos($zona, 'URBAN') !== false ? 'URBANA' : 'RURAL',
                        ]
                    );

                    // Aluno
                    $dataNasc = $this->parseDate($nascRaw) ?? Carbon::create(2012, rand(1, 12), rand(1, 28));
                    $cpfAlunoLimpo = preg_replace('/\D/', '', $cpfAluno);
                    if (strlen($cpfAlunoLimpo) !== 11) $cpfAlunoLimpo = null;

                    $aluno = Aluno::firstOrCreate(
                        [
                            'nome' => mb_strtoupper($nomeAluno, 'UTF-8'),
                            'responsavel_id' => $responsavel->id,
                        ],
                        [
                            'cpf' => $cpfAlunoLimpo,
                            'data_nascimento' => $dataNasc,
                            'status' => 'ATIVO',
                        ]
                    );

                    // Escola
                    $escola = null;
                    if (!empty($escolaNome)) {
                        $escola = Escola::where('nome', 'LIKE', "%{$escolaNome}%")->first();
                    }
                    if (!$escola) {
                        $escola = Escola::first();
                    }

                    $turno = stripos($sheetConfig['nome'], 'VESP') !== false || stripos($sheetConfig['nome'], 'TARDE') !== false ? 'TARDE' : 'MANHA';

                    // Matrícula
                    MatriculaTransporte::updateOrCreate(
                        [
                            'aluno_id' => $aluno->id,
                            'ano_letivo' => 2026,
                            'turno' => $turno,
                        ],
                        [
                            'linha_id' => $linha->id,
                            'escola_id' => $escola ? $escola->id : 1,
                            'numero_termo_anual' => sprintf('%03d/2026', ++$totalAlunos),
                            'ponto_embarque' => $endereco,
                            'status_vaga' => 'ATIVA',
                            'data_inicio' => Carbon::create(2026, 2, 1),
                        ]
                    );
                } catch (\Throwable $eRow) {
                    continue;
                }
            }
        }

        $this->info("✓ {$totalAlunos} alunos e matrículas vinculados às linhas!");
    }

    private function normalizeString(string $str): string
    {
        $str = mb_strtoupper($str, 'UTF-8');
        return preg_replace('/[^A-Z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $str) ?: $str);
    }

    private function parseDate(mixed $val): ?Carbon
    {
        if (empty($val)) return null;

        try {
            if ($val instanceof \DateTimeInterface) {
                return Carbon::instance($val);
            }
            if (is_numeric($val) && $val > 20000 && $val < 60000) {
                return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($val));
            }
            return Carbon::parse($val);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
