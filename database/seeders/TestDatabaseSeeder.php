<?php

namespace Database\Seeders;

use App\Models\Abastecimento;
use App\Models\Aluno;
use App\Models\BairroComunidade;
use App\Models\ControleOleo;
use App\Models\Escala;
use App\Models\Escola;
use App\Models\FilaEspera;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Monitor;
use App\Models\Motorista;
use App\Models\OrdemManutencao;
use App\Models\RegistroFrequencia;
use App\Models\Responsavel;
use App\Models\SolicitacaoRematricula;
use App\Models\SolicitacaoRematriculaItem;
use App\Models\User;
use App\Models\Veiculo;
use App\Models\Zoneamento;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TestDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('🧹 Limpando dados operacionais existentes (TRUNCATE RESTART IDENTITY)...');
        $this->limparBancoOperacional();

        $this->command?->info('📅 Garantindo Anos Letivos (2025, 2026 e 2027) e Usuários SEMED...');
        $this->call(AnoLetivoSeeder::class);
        $users = $this->garantirUsuariosPadrao();

        $this->command?->info('🏘️ Criando Bairros Urbanos e Comunidades Rurais de Pirapora/MG...');
        $bairros = $this->criarBairros();

        $this->command?->info('🏫 Criando Escolas Municipais, Estaduais, CEMEIs e IFNMG...');
        $escolas = $this->criarEscolas();

        $this->command?->info('🚌 Criando Frota de Veículos e Controles de Troca de Óleo (RN-05)...');
        $veiculos = $this->criarVeiculosEControlesOleo();

        $this->command?->info('👨‍✈️ Criando Motoristas e Monitores de Rota...');
        [$motoristas, $monitores] = $this->criarMotoristasEMonitores($users);

        $this->command?->info('🛣️ Criando Linhas de Transporte (2025 e 2026) e Zoneamento...');
        [$linhas2026, $linhas2025] = $this->criarLinhasEZoneamento($bairros, $escolas, $veiculos, $motoristas, $monitores);

        $this->command?->info('👨‍👩‍👧‍👦 Criando Responsáveis, 120 Alunos (Padrão SETE), Matrículas (2025/2026) e Fila de Espera (RN-01/RN-02)...');
        [$responsaveis, $alunos, $matriculas2026] = $this->criarResponsaveisAlunosEMatriculas($bairros, $escolas, $linhas2026, $linhas2025);

        $this->command?->info('📋 Gerando Chamadas de Frequência e Casos de 15 Faltas Consecutivas (RN-03)...');
        $this->criarRegistrosFrequencia($matriculas2026, $monitores);

        $this->command?->info('📝 Criando Solicitações de Rematrícula no Portal da Família (RN-09)...');
        $this->criarSolicitacoesRematricula($responsaveis, $alunos, $escolas, $linhas2026, $users['admin']);

        $this->command?->info('🔧 Criando Ordens de Manutenção (TCE-MG) e Abastecimentos da Frota...');
        $this->criarManutencoesEAbastecimentos($veiculos, $motoristas, $users['frota']);

        $this->command?->info('📆 Gerando Planejamento Mensal de Escalas...');
        $this->criarEscalasMensais($linhas2026, $motoristas, $monitores);

        Cache::flush();
        $this->command?->info('✅ Base de dados de testes gerada com sucesso!');
    }

    private function limparBancoOperacional(): void
    {
        DB::table('users')->update(['motorista_id' => null, 'monitor_id' => null]);

        $tables = [
            'registros_frequencia',
            'filas_espera',
            'solicitacao_rematricula_itens',
            'solicitacoes_rematricula',
            'matriculas_transporte',
            'alunos',
            'responsaveis',
            'escalas',
            'motorista_afastamentos',
            'linha_bairros',
            'linha_escolas',
            'zoneamentos',
            'linhas',
            'monitores',
            'motoristas',
            'abastecimentos',
            'ordens_manutencao',
            'controles_oleo',
            'veiculos',
            'escolas',
            'bairros_comunidades',
            'audit_logs',
        ];

        DB::statement('TRUNCATE TABLE ' . implode(', ', $tables) . ' RESTART IDENTITY CASCADE');
    }

    private function garantirUsuariosPadrao(): array
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@pirapora.mg.gov.br'],
            [
                'name' => 'Coordenador Geral de Transportes',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'ativo' => true,
                'telefone' => '(38) 3741-2400',
            ]
        );

        $frota = User::updateOrCreate(
            ['email' => 'frota@pirapora.mg.gov.br'],
            [
                'name' => 'Gestor de Manutenção & Frota',
                'password' => Hash::make('password'),
                'role' => 'gestor_frota',
                'ativo' => true,
                'telefone' => '(38) 3741-2401',
            ]
        );

        $atendente = User::updateOrCreate(
            ['email' => 'matricula@pirapora.mg.gov.br'],
            [
                'name' => 'Atendente de Matrícula SEMED',
                'password' => Hash::make('password'),
                'role' => 'atendente',
                'ativo' => true,
                'telefone' => '(38) 3741-2402',
            ]
        );

        $motorista = User::updateOrCreate(
            ['email' => 'motorista@pirapora.mg.gov.br'],
            [
                'name' => 'Motorista Escolar Titular',
                'password' => Hash::make('password'),
                'role' => 'motorista',
                'ativo' => true,
                'telefone' => '(38) 3741-2404',
            ]
        );

        $monitor = User::updateOrCreate(
            ['email' => 'monitor@pirapora.mg.gov.br'],
            [
                'name' => 'Monitor Escolar de Rota',
                'password' => Hash::make('password'),
                'role' => 'monitor',
                'ativo' => true,
                'telefone' => '(38) 3741-2403',
            ]
        );

        return compact('admin', 'frota', 'atendente', 'motorista', 'monitor');
    }

    private function criarBairros(): array
    {
        $lista = [
            // Rurais
            ['nome' => 'AARÃO REIS', 'zona' => 'RURAL'],
            ['nome' => 'PACO-PACO', 'zona' => 'RURAL'],
            ['nome' => 'PRATA', 'zona' => 'RURAL'],
            ['nome' => 'FLORESTA', 'zona' => 'RURAL'],
            ['nome' => 'PERNAMBUCO', 'zona' => 'RURAL'],
            ['nome' => 'ATLÂNTICA', 'zona' => 'RURAL'],
            ['nome' => 'PROJETO', 'zona' => 'RURAL'],
            ['nome' => 'CHÁCARAS MUNIZ', 'zona' => 'RURAL'],
            ['nome' => 'FAZENDA PALMEIRAS', 'zona' => 'RURAL'],
            ['nome' => 'COMUNIDADE SÃO FRANCISCO', 'zona' => 'RURAL'],
            // Urbanos
            ['nome' => 'BOM JESUS', 'zona' => 'URBANA'],
            ['nome' => 'SÃO VICENTE', 'zona' => 'URBANA'],
            ['nome' => 'SANTOS DUMONT', 'zona' => 'URBANA'],
            ['nome' => 'CIDADE JARDIM', 'zona' => 'URBANA'],
            ['nome' => 'APARECIDA', 'zona' => 'URBANA'],
            ['nome' => 'SAGRADA FAMÍLIA', 'zona' => 'URBANA'],
            ['nome' => 'INDUSTRIAL', 'zona' => 'URBANA'],
            ['nome' => 'SANTO ANTÔNIO', 'zona' => 'URBANA'],
            ['nome' => 'NOSSA SENHORA DE FÁTIMA', 'zona' => 'URBANA'],
            ['nome' => 'CINQUENTENÁRIO', 'zona' => 'URBANA'],
            ['nome' => 'COELI RIBAS', 'zona' => 'URBANA'],
            ['nome' => 'NOVA PIRAPORA', 'zona' => 'URBANA'],
            ['nome' => 'ELDORADO', 'zona' => 'URBANA'],
            ['nome' => 'CENTRO', 'zona' => 'URBANA'],
        ];

        $now = now();
        $rows = array_map(fn ($item) => array_merge($item, ['created_at' => $now, 'updated_at' => $now]), $lista);
        BairroComunidade::insert($rows);

        $map = [];
        foreach (BairroComunidade::all() as $b) {
            $map[$b->nome] = $b;
        }

        return $map;
    }

    private function criarEscolas(): array
    {
        $seriesFund1 = ['1º Ano', '2º Ano', '3º Ano', '4º Ano', '5º Ano'];
        $seriesFund2 = ['6º Ano', '7º Ano', '8º Ano', '9º Ano'];
        $seriesFundCompleto = array_merge($seriesFund1, $seriesFund2);
        $seriesInfantil = ['1º Período', '2º Período'];
        $seriesMedio = ['1º Ano Médio', '2º Ano Médio', '3º Ano Médio'];
        $seriesTecnico = ['1º Ano Médio', '2º Ano Médio', '3º Ano Médio', 'Curso Técnico Concomitante'];
        $seriesEspecial = ['Atendimento Educacional Especializado'];

        $dados = [
            [
                'nome' => 'E.M. DONA RITA SANTOS BRAGA',
                'codigo_inep' => '31124011',
                'rede' => 'MUNICIPAL',
                'telefone' => '(38) 3741-1510',
                'turnos_atendidos' => 'MANHÃ, TARDE',
                'series_atendidas' => 'Ensino Fundamental (1º ao 9º Ano)',
                'turnos_disponiveis' => ['MANHA', 'TARDE'],
                'series_disponiveis' => $seriesFundCompleto,
                'endereco' => 'Av. Salmeron, 450 - Centro, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'E.M. MATHILDE CORDEIRO AQUINO',
                'codigo_inep' => '31124029',
                'rede' => 'MUNICIPAL',
                'telefone' => '(38) 3741-1522',
                'turnos_atendidos' => 'MANHÃ, TARDE',
                'series_atendidas' => 'Ensino Fundamental (1º ao 9º Ano)',
                'turnos_disponiveis' => ['MANHA', 'TARDE'],
                'series_disponiveis' => $seriesFundCompleto,
                'endereco' => 'Rua Montes Claros, 820 - Santo Antônio, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'E.M. DONA CÂNDIDA MENDES ÁLVARES',
                'codigo_inep' => '31124037',
                'rede' => 'MUNICIPAL',
                'telefone' => '(38) 3741-1535',
                'turnos_atendidos' => 'MANHÃ, TARDE, INTEGRAL',
                'series_atendidas' => 'Ensino Fundamental (1º ao 5º Ano) e Integral',
                'turnos_disponiveis' => ['MANHA', 'TARDE', 'INTEGRAL'],
                'series_disponiveis' => $seriesFund1,
                'endereco' => 'Rua Sete de Setembro, 310 - Bom Jesus, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'E.M. MARIA JOSEFINA SANTOS',
                'codigo_inep' => '31124045',
                'rede' => 'MUNICIPAL',
                'telefone' => '(38) 3741-1548',
                'turnos_atendidos' => 'MANHÃ, TARDE',
                'series_atendidas' => 'Ensino Fundamental (1º ao 9º Ano)',
                'turnos_disponiveis' => ['MANHA', 'TARDE'],
                'series_disponiveis' => $seriesFundCompleto,
                'endereco' => 'Rua Bahia, 195 - Santos Dumont, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'E.M. PREFEITO DR. OTHON BARCELLOS',
                'codigo_inep' => '31124053',
                'rede' => 'MUNICIPAL',
                'telefone' => '(38) 3741-1560',
                'turnos_atendidos' => 'MANHÃ, TARDE',
                'series_atendidas' => 'Ensino Fundamental (1º ao 5º Ano)',
                'turnos_disponiveis' => ['MANHA', 'TARDE'],
                'series_disponiveis' => $seriesFund1,
                'endereco' => 'Rua Tiradentes, 640 - Aparecida, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'CEMEI SEMENTINHA DO SABER',
                'codigo_inep' => '31124061',
                'rede' => 'MUNICIPAL',
                'telefone' => '(38) 3741-1575',
                'turnos_atendidos' => 'MANHÃ, TARDE, INTEGRAL',
                'series_atendidas' => 'Educação Infantil (1º e 2º Período)',
                'turnos_disponiveis' => ['MANHA', 'TARDE', 'INTEGRAL'],
                'series_disponiveis' => $seriesInfantil,
                'endereco' => 'Rua Mato Grosso, 112 - Cidade Jardim, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'CEMEI PEQUENO PRÍNCIPE',
                'codigo_inep' => '31124070',
                'rede' => 'MUNICIPAL',
                'telefone' => '(38) 3741-1588',
                'turnos_atendidos' => 'MANHÃ, TARDE',
                'series_atendidas' => 'Educação Infantil (1º e 2º Período)',
                'turnos_disponiveis' => ['MANHA', 'TARDE'],
                'series_disponiveis' => $seriesInfantil,
                'endereco' => 'Av. Pio XII, 540 - São Vicente, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'E.E. FERNÃO DIAS',
                'codigo_inep' => '31124088',
                'rede' => 'ESTADUAL',
                'telefone' => '(38) 3741-2105',
                'turnos_atendidos' => 'MANHÃ, TARDE, NOITE',
                'series_atendidas' => 'Ensino Fundamental II e Ensino Médio',
                'turnos_disponiveis' => ['MANHA', 'TARDE', 'NOITE'],
                'series_disponiveis' => array_merge($seriesFund2, $seriesMedio),
                'endereco' => 'Praça Melo Viana, 100 - Centro, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'E.E. CORONEL RAMOS',
                'codigo_inep' => '31124096',
                'rede' => 'ESTADUAL',
                'telefone' => '(38) 3741-2140',
                'turnos_atendidos' => 'MANHÃ, TARDE, NOITE',
                'series_atendidas' => 'Ensino Médio Regular e Noturno',
                'turnos_disponiveis' => ['MANHA', 'TARDE', 'NOITE'],
                'series_disponiveis' => $seriesMedio,
                'endereco' => 'Av. São Francisco, 910 - Centro, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'E.E. LUIZ BALBINO',
                'codigo_inep' => '31124100',
                'rede' => 'ESTADUAL',
                'telefone' => '(38) 3741-2180',
                'turnos_atendidos' => 'MANHÃ, TARDE',
                'series_atendidas' => 'Ensino Fundamental II e Ensino Médio',
                'turnos_disponiveis' => ['MANHA', 'TARDE'],
                'series_disponiveis' => array_merge($seriesFund2, $seriesMedio),
                'endereco' => 'Rua Argemiro Peixoto, 250 - Sagrada Família, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'IFNMG - CAMPUS PIRAPORA',
                'codigo_inep' => '31124118',
                'rede' => 'ESTADUAL',
                'telefone' => '(38) 3749-3900',
                'turnos_atendidos' => 'MANHÃ, TARDE, NOITE, INTEGRAL',
                'series_atendidas' => 'Ensino Médio Integrado e Técnico',
                'turnos_disponiveis' => ['MANHA', 'TARDE', 'NOITE', 'INTEGRAL'],
                'series_disponiveis' => $seriesTecnico,
                'endereco' => 'Av. Humberto Mallard, 1355 - Santos Dumont, Pirapora/MG',
                'status' => 'ATIVA',
            ],
            [
                'nome' => 'APAE DE PIRAPORA',
                'codigo_inep' => '31124126',
                'rede' => 'MUNICIPAL',
                'telefone' => '(38) 3741-1920',
                'turnos_atendidos' => 'MANHÃ, TARDE',
                'series_atendidas' => 'Atendimento Educacional Especializado',
                'turnos_disponiveis' => ['MANHA', 'TARDE'],
                'series_disponiveis' => $seriesEspecial,
                'endereco' => 'Rua Antônio Nascimento, 405 - Centro, Pirapora/MG',
                'status' => 'ATIVA',
            ],
        ];

        $escolas = [];
        foreach ($dados as $d) {
            $escolas[] = Escola::create($d);
        }

        return $escolas;
    }

    private function criarVeiculosEControlesOleo(): array
    {
        $specs = [
            // Veículo 0: alocado na Linha 1 (AARÃO REIS) com capacidade 15 para testar 100% de lotação (15/15) + Fila de Espera!
            ['placa' => 'RTA1A01', 'modelo' => 'MICRO-ÔNIBUS VOLARE V8L 4X4 ESCOLARBUS', 'marca' => 'VOLARE', 'tipo' => 'MICROONIBUS', 'cap' => 15, 'tanque' => 150, 'ano' => 2022, 'km' => 64800, 'oleo' => 'REGULAR'],
            ['placa' => 'RTA2B02', 'modelo' => 'ÔNIBUS VW 15.190 EOD CAMINHO DA ESCOLA', 'marca' => 'VOLKSWAGEN', 'tipo' => 'ONIBUS', 'cap' => 44, 'tanque' => 275, 'ano' => 2021, 'km' => 89420, 'oleo' => 'VENCIDO'],
            ['placa' => 'RTA3C03', 'modelo' => 'ÔNIBUS MERCEDES-BENZ OF-1519 R.HD', 'marca' => 'MERCEDES-BENZ', 'tipo' => 'ONIBUS', 'cap' => 44, 'tanque' => 275, 'ano' => 2023, 'km' => 49720, 'oleo' => 'ATENCAO'],
            ['placa' => 'RTA4D04', 'modelo' => 'ÔNIBUS IVECO WAYCLASS 150S21', 'marca' => 'IVECO', 'tipo' => 'ONIBUS', 'cap' => 42, 'tanque' => 250, 'ano' => 2022, 'km' => 71200, 'oleo' => 'REGULAR'],
            ['placa' => 'RTA5E05', 'modelo' => 'ÔNIBUS AGRALE MA 15.0 ORE 3', 'marca' => 'AGRALE', 'tipo' => 'ONIBUS', 'cap' => 44, 'tanque' => 275, 'ano' => 2020, 'km' => 112650, 'oleo' => 'VENCIDO'],
            ['placa' => 'RTA6F06', 'modelo' => 'MICRO-ÔNIBUS MARCOPOLO SENIOR ESCOLAR', 'marca' => 'MARCOPOLO', 'tipo' => 'MICROONIBUS', 'cap' => 28, 'tanque' => 150, 'ano' => 2023, 'km' => 39680, 'oleo' => 'ATENCAO'],
            ['placa' => 'RTA7G07', 'modelo' => 'MICRO-ÔNIBUS VOLARE ATTACK 8 ESCOLAR', 'marca' => 'VOLARE', 'tipo' => 'MICROONIBUS', 'cap' => 26, 'tanque' => 150, 'ano' => 2022, 'km' => 55300, 'oleo' => 'REGULAR'],
            ['placa' => 'RTA8H08', 'modelo' => 'ÔNIBUS VW 15.190 ORE 3 RURAL', 'marca' => 'VOLKSWAGEN', 'tipo' => 'ONIBUS', 'cap' => 44, 'tanque' => 275, 'ano' => 2024, 'km' => 24100, 'oleo' => 'REGULAR'],
            ['placa' => 'RTA9I09', 'modelo' => 'VAN MERCEDES-BENZ SPRINTER 416 ESCOLAR', 'marca' => 'MERCEDES-BENZ', 'tipo' => 'VAN', 'cap' => 19, 'tanque' => 80, 'ano' => 2023, 'km' => 44810, 'oleo' => 'ATENCAO'],
            ['placa' => 'RTB1J10', 'modelo' => 'VAN RENAULT MASTER MINIBUS L3H2', 'marca' => 'RENAULT', 'tipo' => 'VAN', 'cap' => 16, 'tanque' => 80, 'ano' => 2022, 'km' => 61400, 'oleo' => 'REGULAR'],
            ['placa' => 'RTB2K11', 'modelo' => 'ÔNIBUS MERCEDES-BENZ OF-1721 ESCOLAR', 'marca' => 'MERCEDES-BENZ', 'tipo' => 'ONIBUS', 'cap' => 48, 'tanque' => 300, 'ano' => 2021, 'km' => 93500, 'oleo' => 'REGULAR'],
            ['placa' => 'RTB3L12', 'modelo' => 'MICRO-ÔNIBUS NEOBUS THUNDER+ WAY', 'marca' => 'NEOBUS', 'tipo' => 'MICROONIBUS', 'cap' => 28, 'tanque' => 150, 'ano' => 2023, 'km' => 33900, 'oleo' => 'REGULAR'],
            ['placa' => 'RTB4M13', 'modelo' => 'VAN FIAT DUCATO MINIBUS ESCOLAR', 'marca' => 'FIAT', 'tipo' => 'VAN', 'cap' => 16, 'tanque' => 80, 'ano' => 2021, 'km' => 78200, 'oleo' => 'REGULAR'],
            ['placa' => 'RTB5N14', 'modelo' => 'ÔNIBUS VW 15.190 EOD RESERVA TÉCNICA', 'marca' => 'VOLKSWAGEN', 'tipo' => 'ONIBUS', 'cap' => 44, 'tanque' => 275, 'ano' => 2020, 'km' => 104300, 'oleo' => 'REGULAR'],
            ['placa' => 'RTB6P15', 'modelo' => 'MICRO-ÔNIBUS VOLARE V8L ACESSÍVEL', 'marca' => 'VOLARE', 'tipo' => 'MICROONIBUS', 'cap' => 24, 'tanque' => 150, 'ano' => 2024, 'km' => 18500, 'oleo' => 'REGULAR'],
        ];

        $veiculos = [];
        foreach ($specs as $idx => $s) {
            $num = $idx + 1;
            $v = Veiculo::create([
                'e_contas' => sprintf('PAT-2026-%03d', $num),
                'placa' => $s['placa'],
                'renavam' => sprintf('0128493%04d', $num),
                'chassi' => sprintf('9BWZZZ377VT00%04d', $num),
                'marca' => $s['marca'],
                'modelo' => $s['modelo'],
                'ano_fabricacao' => $s['ano'],
                'cor' => 'AMARELA',
                'tipo' => $s['tipo'],
                'capacidade_passageiros' => $s['cap'],
                'capacidade_tanque' => $s['tanque'],
                'frota' => $num <= 12 ? 'PROPRIA' : 'TERCEIRIZADA',
                'km_inicial' => max(0, $s['km'] - 18000),
                'km_atual' => $s['km'],
                'intervalo_km_troca_oleo' => 10000,
                'intervalo_meses_troca_oleo' => 6,
                'seguro_ativo' => true,
                'seguradora' => 'PORTO SEGURO FROTA MUNICIPAL',
                'apolice_seguro' => sprintf('AP-2026-99%03d', $num),
                'vencimento_seguro' => Carbon::now()->addMonths(8),
                'autorizado_viagem' => true,
                'status' => 'OPERACIONAL',
            ]);

            if ($s['oleo'] === 'VENCIDO') {
                $kmUltima = $s['km'] - 10450;
                $kmProxima = $s['km'] - 450; // Saldo negativo (-450 km) -> VENCIDO
                $dataUltima = Carbon::now()->subMonths(5);
            } elseif ($s['oleo'] === 'ATENCAO') {
                $kmUltima = $s['km'] - 9720;
                $kmProxima = $s['km'] + 280; // Saldo <= 500 km (+280 km) -> ATENCAO
                $dataUltima = Carbon::now()->subMonths(4);
            } else {
                $kmUltima = $s['km'] - 3500;
                $kmProxima = $s['km'] + 6500; // Saldo +6500 km -> REGULAR
                $dataUltima = Carbon::now()->subMonths(1);
            }

            ControleOleo::create([
                'veiculo_id' => $v->id,
                'data_ultima_troca' => $dataUltima,
                'km_ultima_troca' => $kmUltima,
                'km_proxima_troca' => $kmProxima,
                'filtro_ar_trocado' => true,
                'filtro_combustivel_trocado' => true,
                'filtro_oleo_trocado' => true,
                'oleo_cambio_trocado' => $num % 2 === 0,
                'observacoes' => 'Revisão preventiva registrada pelo setor de manutenção da SEMED.',
            ]);

            $veiculos[] = $v;
        }

        return $veiculos;
    }

    private function criarMotoristasEMonitores(array $users): array
    {
        $nomesMotoristas = [
            'EUNILTON FERREIRA DOS SANTOS',
            'CARLOS ALBERTO PEREIRA LIMA',
            'JOSÉ ROBERTO ALVES SOUZA',
            'MARCOS ANTÔNIO RODRIGUES',
            'WANDERLEY SILVA OLIVEIRA',
            'SEBASTIÃO GOMES DA COSTA',
            'GILBERTO MENDES CARDOSO',
            'GERALDO MAGELA RIBEIRO',
            'CLÁUDIO HENRIQUE MARTINS',
            'RAIMUNDO NONATO BARBOSA',
            'ANTÔNIO CARLOS TEIXEIRA',
            'VALDEMAR NUNES DE CASTRO',
        ];

        $motoristas = [];
        foreach ($nomesMotoristas as $idx => $nome) {
            $num = $idx + 1;
            $validadeCnh = match ($idx) {
                9 => Carbon::today()->addDays(42),  // ALERTA (<= 60 dias)
                10 => Carbon::today()->addDays(50), // ALERTA (<= 60 dias)
                11 => Carbon::today()->addDays(15), // CRITICO (<= 30 dias)
                default => Carbon::today()->addMonths(18 + $idx), // REGULAR
            };

            $mot = Motorista::create([
                'nome' => $nome,
                'cpf' => self::generateValidCpf(200 + $num),
                'data_nascimento' => Carbon::create(1972 + ($idx % 18), ($idx % 12) + 1, ($idx % 25) + 1),
                'matricula_funcional' => sprintf('MOT-2026-%03d', $num),
                'numero_cnh' => sprintf('0482917%04d', $num),
                'categoria_cnh' => $idx % 3 === 0 ? 'AD' : 'D',
                'validade_cnh' => $validadeCnh,
                'validade_curso_transporte_escolar' => Carbon::today()->addMonths(20),
                'validade_curso_passageiros' => Carbon::today()->addMonths(20),
                'telefone' => sprintf('(38) 9981%d-%04d', $idx % 9, 1100 + $num * 17),
                'status' => 'ATIVO',
            ]);
            $motoristas[] = $mot;
        }

        $nomesMonitores = [
            'ÉRICA CRISTINA ALMEIDA',
            'FERNANDA PAULA ROCHA',
            'JULIANA MARTINS FERREIRA',
            'PATRÍCIA SOARES CAMARGO',
            'CAMILA RIBEIRO CARDOSO',
            'DANIELA LOPES TEIXEIRA',
            'AMANDA GONÇALVES DIAS',
            'VANESSA MOREIRA CASTRO',
            'LUCIANA PEREIRA MENDES',
            'RENATA BARBOSA NOGUEIRA',
        ];

        $monitores = [];
        foreach ($nomesMonitores as $idx => $nome) {
            $num = $idx + 1;
            $mon = Monitor::create([
                'nome' => $nome,
                'cpf' => self::generateValidCpf(400 + $num),
                'matricula_funcional' => sprintf('MON-2026-%03d', $num),
                'telefone' => sprintf('(38) 9972%d-%04d', $idx % 9, 2200 + $num * 23),
                'status' => 'ATIVO',
            ]);
            $monitores[] = $mon;
        }

        // Vincula contas de acesso motorista e monitor
        $users['motorista']->update(['motorista_id' => $motoristas[0]->id]);
        $users['monitor']->update(['monitor_id' => $monitores[0]->id]);

        return [$motoristas, $monitores];
    }

    private function criarLinhasEZoneamento(
        array $bairros,
        array $escolas,
        array $veiculos,
        array $motoristas,
        array $monitores
    ): array {
        $defs = [
            [
                'nome' => 'AARÃO REIS',
                'tipo' => 'RURAL',
                'turno' => 'MANHA',
                'km' => 42.5,
                'bairros' => ['AARÃO REIS', 'FAZENDA PALMEIRAS'],
                'pontos' => 'Porteira Fazenda Palmeiras -> Igreja Comunidade Aarão Reis -> Trevo BR-365 -> Escolas Sede',
            ],
            [
                'nome' => 'PACO-PACO',
                'tipo' => 'RURAL',
                'turno' => 'MANHA',
                'km' => 54.0,
                'bairros' => ['PACO-PACO'],
                'pontos' => 'Assentamento Paco-Paco Gleba A -> Escola Rural Antiga -> Ponte Córrego das Pedras -> Sede',
            ],
            [
                'nome' => 'PRATA',
                'tipo' => 'RURAL',
                'turno' => 'TARDE',
                'km' => 48.0,
                'bairros' => ['PRATA'],
                'pontos' => 'Comunidade da Prata -> Fazenda Boa Vista -> Estrada Vicinal KM 12 -> Sede',
            ],
            [
                'nome' => 'FLORESTA',
                'tipo' => 'RURAL',
                'turno' => 'MANHA',
                'km' => 38.5,
                'bairros' => ['FLORESTA', 'COMUNIDADE SÃO FRANCISCO'],
                'pontos' => 'Povoado Floresta -> Comunidade São Francisco -> Posto Fiscal -> Sede',
            ],
            [
                'nome' => 'PERNAMBUCO',
                'tipo' => 'RURAL',
                'turno' => 'TARDE',
                'km' => 51.0,
                'bairros' => ['PERNAMBUCO'],
                'pontos' => 'Fazenda Pernambuco -> Mata da Jaíba -> Estrada Cascalhada KM 8 -> Sede',
            ],
            [
                'nome' => 'ATLÂNTICA',
                'tipo' => 'RURAL',
                'turno' => 'MANHA',
                'km' => 36.0,
                'bairros' => ['ATLÂNTICA'],
                'pontos' => 'Fazenda Atlântica -> Viveiro Florestal -> Trevo Industrial -> Sede',
            ],
            [
                'nome' => 'PROJETO (TARDE)',
                'tipo' => 'RURAL',
                'turno' => 'TARDE',
                'km' => 44.0,
                'bairros' => ['PROJETO'],
                'pontos' => 'Perímetro Irrigado Pirapora -> Setor Agrícola 2 -> Caixa D’Água -> Sede',
            ],
            [
                'nome' => 'CHÁCARAS MUNIZ (MAT)',
                'tipo' => 'RURAL',
                'turno' => 'MANHA',
                'km' => 28.0,
                'bairros' => ['CHÁCARAS MUNIZ'],
                'pontos' => 'Chácaras Muniz Entrada Principal -> Rua das Mangueiras -> Avenida Brasil -> Sede',
            ],
            [
                'nome' => 'BOM JESUS / SANTOS DUMONT',
                'tipo' => 'URBANA',
                'turno' => 'MANHA',
                'km' => 22.0,
                'bairros' => ['BOM JESUS', 'SANTOS DUMONT', 'CIDADE JARDIM'],
                'pontos' => 'Praça do Bom Jesus -> Av. Humberto Mallard -> Rotatória Cidade Jardim -> Escolas Polo',
            ],
            [
                'nome' => 'SÃO VICENTE / NOVA PIRAPORA',
                'tipo' => 'URBANA',
                'turno' => 'NOITE',
                'km' => 25.0,
                'bairros' => ['SÃO VICENTE', 'NOVA PIRAPORA', 'ELDORADO', 'INDUSTRIAL'],
                'pontos' => 'Terminal São Vicente -> Quadra Nova Pirapora -> Av. Pio XII -> Escolas Estaduais e IFNMG',
            ],
        ];

        $linhas2025 = [];
        $linhas2026 = [];
        $linhaBairrosRows = [];
        $linhaEscolasRows = [];
        $zoneamentoRows = [];
        $now = now();

        foreach ($defs as $idx => $d) {
            $veiculo = $veiculos[$idx];
            $motorista = $motoristas[$idx];
            $monitor = $monitores[$idx];

            // Linha histórica 2025
            $l2025 = Linha::create([
                'nome' => $d['nome'],
                'tipo_itinerario' => $d['tipo'],
                'turno' => $d['turno'],
                'ano_letivo' => 2025,
                'km_estimada' => $d['km'],
                'veiculo_id' => $veiculo->id,
                'motorista_titular_id' => $motorista->id,
                'monitor_titular_id' => $monitor->id,
                'itinerario_fazendas_pontos' => $d['pontos'],
                'observacoes' => 'Itinerário homologado pela SEMED para o Ano Letivo 2025.',
            ]);
            $linhas2025[] = $l2025;

            // Linha ativa 2026
            $l2026 = Linha::create([
                'nome' => $d['nome'],
                'tipo_itinerario' => $d['tipo'],
                'turno' => $d['turno'],
                'ano_letivo' => 2026,
                'km_estimada' => $d['km'],
                'veiculo_id' => $veiculo->id,
                'motorista_titular_id' => $motorista->id,
                'monitor_titular_id' => $monitor->id,
                'itinerario_fazendas_pontos' => $d['pontos'],
                'observacoes' => 'Itinerário oficial homologado pela SEMED para o Ano Letivo 2026.',
                'linha_origem_id' => $l2025->id,
            ]);
            $linhas2026[] = $l2026;

            foreach ([$l2025, $l2026] as $linhaObj) {
                foreach ($d['bairros'] as $bNome) {
                    if (!isset($bairros[$bNome])) {
                        continue;
                    }
                    $bObj = $bairros[$bNome];
                    $linhaBairrosRows[] = [
                        'linha_id' => $linhaObj->id,
                        'bairro_id' => $bObj->id,
                        'turno' => $d['turno'],
                        'sentido' => 'AMBOS',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach ($escolas as $esc) {
                    $linhaEscolasRows[] = [
                        'linha_id' => $linhaObj->id,
                        'escola_id' => $esc->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // Zoneamento Geográfico (RN-10)
            foreach ($d['bairros'] as $bNome) {
                foreach (array_slice($escolas, 0, 4) as $esc) {
                    $zoneamentoRows[] = [
                        'localidade_origem' => $bNome,
                        'turno' => $d['turno'],
                        'escola_id' => $esc->id,
                        'linha_id' => $l2026->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        DB::table('linha_bairros')->insert($linhaBairrosRows);
        DB::table('linha_escolas')->insert($linhaEscolasRows);
        Zoneamento::insert($zoneamentoRows);

        return [$linhas2026, $linhas2025];
    }

    private function criarResponsaveisAlunosEMatriculas(
        array $bairros,
        array $escolas,
        array $linhas2026,
        array $linhas2025
    ): array {
        $prenomesFemininos = [
            'ANA CLARA', 'MARIA EDUARDA', 'JÚLIA', 'ALICE', 'LAURA', 'MANUELA', 'VALENTINA', 'SOPHIA',
            'ISABELLA', 'HELOÍSA', 'LUÍSA', 'CECÍLIA', 'ELOÁ', 'LÍVIA', 'MARIANA', 'BEATRIZ',
            'GABRIELA', 'YASMIN', 'CAMILA', 'LETÍCIA', 'AMANDA', 'LARISSA', 'VITÓRIA', 'NICOLE',
            'BIANCA', 'MELISSA', 'SARAH', 'LORENA', 'CATARINA', 'MIRELLA',
        ];

        $prenomesMasculinos = [
            'MIGUEL', 'ARTHUR', 'GAEL', 'HEITOR', 'THEO', 'DAVI', 'GABRIEL', 'BERNARDO',
            'SAMUEL', 'JOÃO PEDRO', 'PEDRO HENRIQUE', 'LUCAS', 'MATHEUS', 'GUILHERME', 'NICOLAS', 'RAFAEL',
            'GUSTAVO', 'FELIPE', 'ENZO GABRIEL', 'LEONARDO', 'CAIO', 'VINÍCIUS', 'BRUNO', 'DANIEL',
            'EDUARDO', 'HENRIQUE', 'THIAGO', 'MURILO', 'VITOR HUGO', 'JOÃO MIGUEL',
        ];

        $prenomesMaes = [
            'MARIA APARECIDA', 'ANA PAULA', 'FRANCISCA', 'ANTÔNIA', 'ADRIANA', 'JULIANA', 'MÁRCIA', 'FERNANDA',
            'PATRÍCIA', 'ALINE', 'SANDRA', 'CAMILA', 'AMANDA', 'BRUNA', 'JÉSSICA', 'LETÍCIA',
            'VANESSA', 'CRISTIANE', 'ROSÂNGELA', 'SIMONE', 'CLÁUDIA', 'RITA DE CÁSSIA', 'ELIANE', 'SOLANGE',
            'VERA LÚCIA', 'SONIA MARIA', 'LUCIANA', 'FABIANA', 'RENATA', 'SILVANA',
        ];

        $prenomesPais = [
            'JOSÉ CARLOS', 'ANTÔNIO MARCOS', 'JOÃO BATISTA', 'FRANCISCO', 'CARLOS EDUARDO', 'PAULO SÉRGIO', 'PEDRO PAULO', 'LUCAS GABRIEL',
            'LUIZ FERNANDO', 'MARCOS VINÍCIUS', 'LUÍS CARLOS', 'RAFAEL AUGUSTO', 'RODRIGO', 'MARCELO', 'BRUNO CÉSAR', 'EDUARDO',
            'FELIPE', 'RAIMUNDO', 'ROBERTO', 'SEBASTIÃO', 'GERALDO', 'ADRIANO', 'ALEXANDRE', 'ANDRÉ LUIZ',
            'FERNANDO', 'FÁBIO', 'MÁRCIO', 'SÉRGIO', 'CRISTIANO', 'LEANDRO',
        ];

        $sobrenomes = [
            'SILVA', 'SANTOS', 'OLIVEIRA', 'SOUZA', 'RODRIGUES', 'FERREIRA', 'ALVES', 'PEREIRA',
            'LIMA', 'GOMES', 'COSTA', 'RIBEIRO', 'MARTINS', 'CARVALHO', 'ALMEIDA', 'LOPES',
            'SOARES', 'FERNANDES', 'VIEIRA', 'BARBOSA', 'ROCHA', 'DIAS', 'NASCIMENTO', 'ANDRADE',
            'MOREIRA', 'NUNES', 'MARQUES', 'MACHADO', 'MENDES', 'FREITAS',
        ];

        $coresRaca = ['PARDA', 'PARDA', 'PARDA', 'BRANCA', 'BRANCA', 'PRETA', 'PRETA', 'AMARELA', 'INDIGENA'];

        // Distribuição intencional cobrindo todas as opções do cadastro e as 4 categorias do SETE
        $parentescos = [
            'MAE', 'MAE', 'MAE', 'MAE', 'MAE',
            'PAI', 'PAI',
            'PADRASTO',
            'MADRASTA',
            'AVO', 'AVO',
            'IRMAO',
            'OUTRO',
        ];

        // Mapa de bairros por linha (índices 0 a 9)
        $bairrosPorLinha = [
            0 => ['nome' => 'AARÃO REIS', 'zona' => 'RURAL', 'logradouro' => 'Estrada Rural Aarão Reis'],
            1 => ['nome' => 'PACO-PACO', 'zona' => 'RURAL', 'logradouro' => 'Assentamento Paco-Paco Gleba'],
            2 => ['nome' => 'PRATA', 'zona' => 'RURAL', 'logradouro' => 'Comunidade Rural da Prata'],
            3 => ['nome' => 'FLORESTA', 'zona' => 'RURAL', 'logradouro' => 'Povoado Floresta Rio São Francisco'],
            4 => ['nome' => 'PERNAMBUCO', 'zona' => 'RURAL', 'logradouro' => 'Fazenda Pernambuco'],
            5 => ['nome' => 'ATLÂNTICA', 'zona' => 'RURAL', 'logradouro' => 'Comunidade Rural Atlântica'],
            6 => ['nome' => 'PROJETO', 'zona' => 'RURAL', 'logradouro' => 'Perímetro Irrigado Projeto'],
            7 => ['nome' => 'CHÁCARAS MUNIZ', 'zona' => 'RURAL', 'logradouro' => 'Rua das Chácaras Muniz'],
            8 => ['nome' => 'BOM JESUS', 'zona' => 'URBANA', 'logradouro' => 'Rua Sete de Setembro'],
            9 => ['nome' => 'SÃO VICENTE', 'zona' => 'URBANA', 'logradouro' => 'Avenida Pio XII'],
        ];

        // 1. Criar 90 Responsáveis em lote
        $now = now();
        $respRows = [];
        for ($r = 1; $r <= 90; $r++) {
            $linhaIdx = ($r - 1) % 10;
            $bInfo = $bairrosPorLinha[$linhaIdx];
            $sob1 = $sobrenomes[$r % count($sobrenomes)];
            $sob2 = $sobrenomes[($r * 3) % count($sobrenomes)];
            if ($sob1 === $sob2) {
                $sob2 = 'CARDOSO';
            }

            $isMasculinoResp = ($r % 4 === 0);
            $prenomeResp = $isMasculinoResp
                ? $prenomesPais[$r % count($prenomesPais)]
                : $prenomesMaes[$r % count($prenomesMaes)];

            $nomeResp = "{$prenomeResp} {$sob1} {$sob2}";
            $enderecoResp = $bInfo['zona'] === 'RURAL'
                ? "{$bInfo['logradouro']}, KM " . (($r % 18) + 1)
                : "{$bInfo['logradouro']}, Nº " . (100 + $r * 7);

            $respRows[] = [
                'nome' => $nomeResp,
                'cpf' => self::generateValidCpf(1000 + $r),
                'data_nascimento' => Carbon::create(1975 + ($r % 18), ($r % 12) + 1, ($r % 27) + 1)->toDateString(),
                'codigo_acesso' => sprintf('GTEM-%04d', 1000 + $r),
                'telefone_principal' => sprintf('(38) 999%02d-%04d', $r % 90 + 10, 1000 + $r * 19),
                'telefone_secundario' => sprintf('(38) 998%02d-%04d', $r % 90 + 10, 2000 + $r * 13),
                'endereco_residencial' => $enderecoResp,
                'bairro_comunidade' => $bInfo['nome'],
                'zona' => $bInfo['zona'],
                'tentativas_falhas' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        Responsavel::insert($respRows);
        $responsaveis = Responsavel::orderBy('id')->get()->all();

        // 2. Criar 120 Alunos (os primeiros 30 responsáveis têm 2 filhos cada = 60 alunos; os outros 60 têm 1 filho cada = 60 alunos -> total 120 alunos)
        $alunoRows = [];
        $alunoMeta = [];
        $ocupacaoLinha0 = 0;

        for ($i = 1; $i <= 120; $i++) {
            if ($i <= 60) {
                $respIdx = (int) floor(($i - 1) / 2); // 0..29 (2 irmãos por família)
                $ordemFilhoFamilia = (($i - 1) % 2) + 1;
            } else {
                $respIdx = $i - 31; // 30..89
                $ordemFilhoFamilia = 1;
            }

            $responsavel = $responsaveis[$respIdx];

            if ($i <= 25) {
                $linhaIdx = 0;
            } else {
                $linhaIdx = (($i - 26) % 9) + 1; // Linhas 1 a 9
            }

            $bInfo = $bairrosPorLinha[$linhaIdx];
            $linha2026 = $linhas2026[$linhaIdx];
            $linha2025 = $linhas2025[$linhaIdx];

            $isFeminino = ($i % 2 === 1);
            $sexo = $isFeminino ? 'FEMININO' : 'MASCULINO';
            $prenomeAluno = $isFeminino
                ? $prenomesFemininos[(int) floor($i / 2) % count($prenomesFemininos)]
                : $prenomesMasculinos[(int) floor($i / 2) % count($prenomesMasculinos)];

            $sob1 = $sobrenomes[$respIdx % count($sobrenomes)];
            $sob2 = $sobrenomes[($respIdx * 3) % count($sobrenomes)];
            if ($sob1 === $sob2) {
                $sob2 = 'CARDOSO';
            }

            $sufixoIrmao = $ordemFilhoFamilia === 2 ? ($isFeminino ? ' SEGUNDA' : ' JÚNIOR') : '';
            $nomeAluno = "{$prenomeAluno}{$sufixoIrmao} {$sob1} {$sob2}";

            $nomeMae = "{$prenomesMaes[$respIdx % count($prenomesMaes)]} {$sob1} {$sob2}";
            $nomePai = "{$prenomesPais[$respIdx % count($prenomesPais)]} {$sob1} {$sob2}";
            $parentesco = $parentescos[$i % count($parentescos)];

            if ($parentesco === 'MAE') {
                $nomeMae = $responsavel->nome;
            } elseif ($parentesco === 'PAI') {
                $nomePai = $responsavel->nome;
            }

            if ($linhaIdx === 9) {
                $escola = ($i % 2 === 0) ? $escolas[8] : $escolas[10];
                $serie = ($i % 3 === 0) ? 'Curso Técnico Concomitante' : (($i % 2 === 0) ? '2º Ano Médio' : '3º Ano Médio');
                $turno = ($i % 4 === 0) ? 'INTEGRAL' : 'NOITE';
                $anoNasc = 2008 + ($i % 3);
            } elseif ($i % 11 === 0) {
                $escola = ($i % 2 === 0) ? $escolas[5] : $escolas[6];
                $serie = ($i % 2 === 0) ? '1º Período' : '2º Período';
                $turno = ($i % 3 === 0) ? 'INTEGRAL' : $linha2026->turno;
                $anoNasc = 2020 + ($i % 2);
            } elseif ($i % 15 === 0) {
                $escola = $escolas[11];
                $serie = 'Atendimento Educacional Especializado';
                $turno = $linha2026->turno;
                $anoNasc = 2012 + ($i % 5);
            } elseif ($i % 5 === 0) {
                $escola = ($i % 2 === 0) ? $escolas[7] : $escolas[9];
                $serie = (($i % 3) + 1) . 'º Ano Médio';
                $turno = $linha2026->turno;
                $anoNasc = 2009 + ($i % 3);
            } else {
                $escola = $escolas[$i % 5];
                $anoEscolar = ($i % 9) + 1;
                $serie = "{$anoEscolar}º Ano";
                $turno = ($escola->id === $escolas[2]->id && $i % 7 === 0) ? 'INTEGRAL' : $linha2026->turno;
                $anoNasc = 2019 - $anoEscolar;
            }

            $isPcd = ($i % 15 === 0) || ($i % 19 === 0);
            $numeroEnd = $bInfo['zona'] === 'RURAL' ? 'KM ' . (($i % 22) + 1) : (string) (110 + $i * 5);
            $complemento = $bInfo['zona'] === 'RURAL' ? 'Sítio São Francisco' : 'Casa';

            $vaiParaFila = ($linhaIdx === 0 && $ocupacaoLinha0 >= 15);
            if (!$vaiParaFila && $linhaIdx === 0) {
                $ocupacaoLinha0++;
            }

            $alunoRows[] = [
                'responsavel_id' => $responsavel->id,
                'nome' => $nomeAluno,
                'cpf' => self::generateValidCpf(3000 + $i),
                'data_nascimento' => Carbon::create($anoNasc, ($i % 12) + 1, ($i % 27) + 1)->toDateString(),
                'sexo' => $sexo,
                'matricula_escolar' => sprintf('CENSO-2026-%05d', 10000 + $i),
                'cor_raca' => $coresRaca[$i % count($coresRaca)],
                'nome_mae' => $nomeMae,
                'nome_pai' => $nomePai,
                'parentesco_responsavel' => $parentesco,
                'cep' => sprintf('3927%d-%03d', $linhaIdx % 8, 100 + $i),
                'endereco' => $bInfo['logradouro'],
                'numero' => $numeroEnd,
                'complemento' => $complemento,
                'bairro' => $bInfo['nome'],
                'cidade' => 'Pirapora',
                'telefone_contato' => $responsavel->telefone_principal,
                'telefone_contato_2' => $responsavel->telefone_secundario,
                'necessidades_especiais' => $isPcd,
                'detalhes_medicos' => $isPcd ? 'Acompanhamento prioritário de embarque e assento reservado na primeira fileira.' : null,
                'status' => $vaiParaFila ? 'EM_ESPERA' : 'ATIVO',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $alunoMeta[$i] = [
                'vaiParaFila' => $vaiParaFila,
                'linha2026' => $linha2026,
                'linha2025' => $linha2025,
                'escola' => $escola,
                'turno' => $turno,
                'serie' => $serie,
                'ponto_embarque' => "{$bInfo['logradouro']} ({$numeroEnd}) - {$bInfo['nome']}",
                'identificador_matricula' => sprintf('%s/%02d', $responsavel->codigo_acesso, $ordemFilhoFamilia),
            ];
        }

        Aluno::insert($alunoRows);
        $alunos = Aluno::orderBy('id')->get()->all();

        $filaRows = [];
        $matRows = [];
        $posicaoFilaLinha0 = 0;
        $termoSeq2026 = 0;
        $termoSeq2025 = 0;
        $familiaSeq = [];

        foreach ($alunos as $idx => $aluno) {
            $meta = $alunoMeta[$idx + 1];
            $respId = $aluno->responsavel_id;
            $codigoFamiliar = sprintf('GTEM-%04d', 1000 + $respId);

            if ($meta['vaiParaFila']) {
                $posicaoFilaLinha0++;
                $filaRows[] = [
                    'aluno_id' => $aluno->id,
                    'linha_id' => $meta['linha2026']->id,
                    'escola_id' => $meta['escola']->id,
                    'ano_letivo' => 2026,
                    'turno' => $meta['turno'],
                    'posicao' => $posicaoFilaLinha0,
                    'data_solicitacao' => Carbon::now()->subDays(20 - $posicaoFilaLinha0),
                    'status' => 'AGUARDANDO',
                    'observacoes' => "Linha {$meta['linha2026']->nome} atingiu lotação máxima (15/15 passageiros - RN-01). Suplente aguardando vaga (#{$posicaoFilaLinha0}).",
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                continue;
            }

            $familiaSeq[$respId] = ($familiaSeq[$respId] ?? 0) + 1;
            $idMat2026 = sprintf('%s/%02d', $codigoFamiliar, $familiaSeq[$respId]);

            $termoSeq2026++;
            $matRows[] = [
                'aluno_id' => $aluno->id,
                'linha_id' => $meta['linha2026']->id,
                'escola_id' => $meta['escola']->id,
                'ano_letivo' => 2026,
                'numero_termo_anual' => sprintf('%04d/2026', $termoSeq2026),
                'identificador_matricula' => $idMat2026,
                'turno' => $meta['turno'],
                'serie' => $meta['serie'],
                'ponto_embarque' => $meta['ponto_embarque'],
                'status_vaga' => 'ATIVA',
                'data_inicio' => '2026-02-02',
                'data_fim' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($termoSeq2026 <= 80) {
                $familiaSeq[$respId] = ($familiaSeq[$respId] ?? 0) + 1;
                $idMat2025 = sprintf('%s/%02d', $codigoFamiliar, $familiaSeq[$respId]);

                $termoSeq2025++;
                $matRows[] = [
                    'aluno_id' => $aluno->id,
                    'linha_id' => $meta['linha2025']->id,
                    'escola_id' => $meta['escola']->id,
                    'ano_letivo' => 2025,
                    'numero_termo_anual' => sprintf('%04d/2025', $termoSeq2025),
                    'identificador_matricula' => $idMat2025,
                    'turno' => $meta['turno'],
                    'serie' => $meta['serie'],
                    'ponto_embarque' => $meta['ponto_embarque'],
                    'status_vaga' => 'ATIVA',
                    'data_inicio' => '2025-02-03',
                    'data_fim' => '2025-12-19',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($filaRows)) {
            FilaEspera::insert($filaRows);
        }
        foreach (array_chunk($matRows, 100) as $chunk) {
            MatriculaTransporte::insert($chunk);
        }

        $matriculas2026 = MatriculaTransporte::where('ano_letivo', 2026)->orderBy('id')->get()->all();

        return [$responsaveis, $alunos, $matriculas2026];
    }

    private function criarRegistrosFrequencia(array $matriculas2026, array $monitores): void
    {
        // Gera os últimos 18 dias úteis
        $diasLetivos = [];
        $cursor = Carbon::today();
        while (count($diasLetivos) < 18) {
            if (!$cursor->isWeekend()) {
                $diasLetivos[] = $cursor->copy()->toDateString();
            }
            $cursor->subDay();
        }
        $diasLetivos = array_reverse($diasLetivos); // Ordem cronológica (mais antigo -> hoje)

        // Aplicamos frequência detalhada nos primeiros 45 alunos matriculados (incluindo toda a Linha 1 do motorista/monitor logado)
        $amostra = array_slice($matriculas2026, 0, 45);
        $monitorPadrao = $monitores[0];
        $rows = [];
        $now = now();

        foreach ($amostra as $idx => $mat) {
            // Cenários RN-03:
            // idx 0, 1, 2 -> 16, 17 e 15 faltas consecutivas recentes (Alerta Crítico RN-03 >= 15 faltas)
            // idx 3, 4, 5, 6 -> 11 a 13 faltas consecutivas recentes (Alerta de Atenção)
            // demais -> Frequência regular (~92% de presença)
            $faltasRecentesAlvo = match ($idx) {
                0 => 16,
                1 => 17,
                2 => 15,
                3 => 13,
                4 => 12,
                5 => 11,
                6 => 10,
                default => 0,
            };

            $totalDias = count($diasLetivos);
            foreach ($diasLetivos as $dIdx => $dataStr) {
                $diasParaTras = $totalDias - 1 - $dIdx; // 0 = último dia (hoje)

                if ($faltasRecentesAlvo > 0) {
                    $presente = $diasParaTras >= $faltasRecentesAlvo;
                } else {
                    $presente = (($idx + $dIdx) % 11 !== 0);
                }

                $rows[] = [
                    'matricula_transporte_id' => $mat->id,
                    'data' => $dataStr,
                    'presente' => $presente,
                    'justificativa' => !$presente && $faltasRecentesAlvo === 0 ? 'Ausência comunicada pelo responsável' : null,
                    'monitor_id' => $monitorPadrao->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            RegistroFrequencia::insert($chunk);
        }
    }

    private function criarSolicitacoesRematricula(
        array $responsaveis,
        array $alunos,
        array $escolas,
        array $linhas2026,
        User $admin
    ): void {
        // Cria 20 solicitações de rematrícula (8 PENDENTE, 8 DEFERIDA, 4 INDEFERIDA)
        for ($s = 0; $s < 20; $s++) {
            $resp = $responsaveis[$s];
            $status = match (true) {
                $s < 8 => 'PENDENTE',
                $s < 16 => 'DEFERIDA',
                default => 'INDEFERIDA',
            };

            $sol = SolicitacaoRematricula::create([
                'responsavel_id' => $resp->id,
                'protocolo' => sprintf('GTEM-%04d/2026-R', $s + 1),
                'ano_letivo_alvo' => 2026,
                'status' => $status,
                'homologado_por_user_id' => $status !== 'PENDENTE' ? $admin->id : null,
                'homologado_em' => $status !== 'PENDENTE' ? Carbon::now()->subDays(20 - $s) : null,
                'observacoes' => match ($status) {
                    'DEFERIDA' => 'Documentação e endereço conferidos e aprovados pela comissão SEMED.',
                    'INDEFERIDA' => 'Distância inferior a 2 km da unidade escolar urbana sem barreira física (RN-10).',
                    default => 'Solicitação enviada pelo Portal da Família aguardando análise da SEMED.',
                },
            ]);

            $filhos = Aluno::where('responsavel_id', $resp->id)->get();
            foreach ($filhos as $filho) {
                $mat = MatriculaTransporte::where('aluno_id', $filho->id)->where('ano_letivo', 2026)->first();
                SolicitacaoRematriculaItem::create([
                    'solicitacao_rematricula_id' => $sol->id,
                    'aluno_id' => $filho->id,
                    'escola_id' => $mat?->escola_id ?? $escolas[0]->id,
                    'turno' => $mat?->turno ?? 'MANHA',
                    'serie' => $mat?->serie ?? '5º Ano',
                    'linha_id' => $mat?->linha_id ?? $linhas2026[0]->id,
                    'status' => $status,
                ]);
            }
        }
    }

    private function criarManutencoesEAbastecimentos(array $veiculos, array $motoristas, User $gestorFrota): void
    {
        $oficinas = [
            'AUTO MECÂNICA SÃO FRANCISCO LTDA',
            'DIESEL CENTER NORTE DE MINAS',
            'OFICINA & RETÍFICA PIRAPORA',
            'ELETROAUTO E AR CONDICIONADO CENTRAL',
            'PNEUS & ALINHAMENTO RIO GRANDE',
        ];

        $servicosCatalogo = [
            ['desc' => 'Troca preventiva de óleo motor 15W40, filtro de óleo, filtro de combustível e filtro de ar', 'tipo' => 'PREVENTIVA', 'pecas' => 780.00, 'mo' => 240.00],
            ['desc' => 'Substituição de lonas de freio dianteiras e traseiras, revisão de cuícas e válvulas pneumáticas', 'tipo' => 'PREVENTIVA', 'pecas' => 1450.00, 'mo' => 520.00],
            ['desc' => 'Substituição do kit de embreagem (platô, disco e rolamento) e retentor do volante', 'tipo' => 'CORRETIVA', 'pecas' => 2890.00, 'mo' => 950.00],
            ['desc' => 'Revisão elétrica completa, tacógrafo aferido INMETRO, lanternas de sinalização escolar e faixa refletiva', 'tipo' => 'PREVENTIVA', 'pecas' => 640.00, 'mo' => 380.00],
            ['desc' => 'Troca de 2 pneus radiais 275/80 R22.5, alinhamento e balanceamento do eixo dianteiro', 'tipo' => 'PREVENTIVA', 'pecas' => 4200.00, 'mo' => 320.00],
            ['desc' => 'Reparo na bomba injetora de alta pressão e limpeza de bicos injetores Diesel S10', 'tipo' => 'CORRETIVA', 'pecas' => 1950.00, 'mo' => 780.00],
            ['desc' => 'Substituição de amortecedores, buchas do feixe de molas e barra estabilizadora para estrada rural', 'tipo' => 'CORRETIVA', 'pecas' => 1680.00, 'mo' => 600.00],
            ['desc' => 'Higienização interna, reparo em cintos de segurança de todos os assentos e extintor ABC', 'tipo' => 'PREVENTIVA', 'pecas' => 540.00, 'mo' => 260.00],
        ];

        $postos = [
            'POSTO SÃO FRANCISCO PIRAPORA LTDA',
            'AUTO POSTO TREVO BR-365',
            'POSTO RIO MINAS COMBUSTÍVEIS',
        ];

        $osSeq = 1;
        $reqSeq = 1;
        $osRows = [];
        $abastRows = [];
        $now = now();

        foreach ($veiculos as $vIdx => $veiculo) {
            $motorista = $motoristas[$vIdx % count($motoristas)];

            // 4 Ordens de Manutenção por veículo (60 no total)
            for ($m = 0; $m < 4; $m++) {
                $srv = $servicosCatalogo[($vIdx + $m) % count($servicosCatalogo)];
                $fator = 1 + (($vIdx % 4) * 0.08);
                $pecas = round($srv['pecas'] * $fator, 2);
                $mo = round($srv['mo'] * $fator, 2);
                $dataServico = Carbon::now()->subDays(($m * 35) + ($vIdx * 2) + 3)->toDateString();

                $osRows[] = [
                    'veiculo_id' => $veiculo->id,
                    'numero_ordem' => sprintf('OS-2026-%04d', $osSeq++),
                    'servico_executado' => $srv['desc'],
                    'tipo_manutencao' => $srv['tipo'],
                    'fase' => 'FINALIZADA',
                    'oficina_fornecedor' => $oficinas[($vIdx + $m) % count($oficinas)],
                    'data_servico' => $dataServico,
                    'km_momento' => max(1000, $veiculo->km_atual - (($m + 1) * 2500)),
                    'valor_pecas' => $pecas,
                    'valor_servicos' => $mo,
                    'valor_total' => $pecas + $mo,
                    'observacoes' => 'Serviço auditado e homologado com nota fiscal anexada ao processo E-Contas TCE-MG.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // 4 Abastecimentos por veículo (60 no total) com progressão de hodômetro
            $kmBase = $veiculo->km_atual - 2400;
            $precoUnit = 6.180;
            for ($a = 1; $a <= 4; $a++) {
                $kmRodados = 520 + (($vIdx + $a) * 18);
                $hodometro = $kmBase + ($a * 600);
                $litros = $veiculo->tipo === 'VAN' ? round($kmRodados / 8.8, 2) : round($kmRodados / 3.9, 2);
                $consumo = round($kmRodados / $litros, 2);
                $total = round($litros * $precoUnit, 2);

                $abastRows[] = [
                    'veiculo_id' => $veiculo->id,
                    'motorista_id' => $motorista->id,
                    'user_id' => $gestorFrota->id,
                    'data_abastecimento' => Carbon::now()->subDays((4 - $a) * 12 + ($vIdx % 5))->toDateString(),
                    'hora_abastecimento' => sprintf('%02d:%02d:00', 7 + ($a % 10), ($vIdx * 7) % 60),
                    'hodometro_km' => $hodometro,
                    'tipo_combustivel' => 'DIESEL_S10',
                    'quantidade_litros' => $litros,
                    'valor_unitario' => $precoUnit,
                    'valor_total' => $total,
                    'posto_combustivel' => $postos[($vIdx + $a) % count($postos)],
                    'numero_requisicao' => sprintf('REQ-2026-%04d', $reqSeq),
                    'cupom_fiscal' => sprintf('NFCE-%06d', 45000 + $reqSeq),
                    'tanque_cheio' => true,
                    'km_rodados' => $kmRodados,
                    'consumo_medio_kml' => $consumo,
                    'observacoes' => 'Abastecimento regular da frota escolar.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $reqSeq++;
            }
        }

        OrdemManutencao::insert($osRows);
        Abastecimento::insert($abastRows);
    }

    private function criarEscalasMensais(array $linhas2026, array $motoristas, array $monitores): void
    {
        $inicioMes = Carbon::now()->startOfMonth();
        $diasUteis = [];
        for ($d = 0; $d < 22; $d++) {
            $data = $inicioMes->copy()->addDays($d);
            if (!$data->isWeekend()) {
                $diasUteis[] = $data->toDateString();
            }
        }

        $motoristaReserva = $motoristas[10]; // Motorista reserva para substituições
        $escalaRows = [];
        $now = now();

        foreach ($linhas2026 as $lIdx => $linha) {
            foreach (array_slice($diasUteis, 0, 12) as $dIdx => $dataStr) {
                $isSubstituto = ($lIdx < 4 && $dIdx === 5);

                $escalaRows[] = [
                    'data' => $dataStr,
                    'linha_id' => $linha->id,
                    'veiculo_id' => $linha->veiculo_id,
                    'motorista_id' => $isSubstituto ? $motoristaReserva->id : $linha->motorista_titular_id,
                    'is_substituto' => $isSubstituto,
                    'motorista_titular_id' => $isSubstituto ? $linha->motorista_titular_id : null,
                    'motivo_substituicao' => $isSubstituto ? 'Consulta médica agendada do condutor titular' : null,
                    'monitor_id' => $linha->monitor_titular_id ?? $monitores[$lIdx % count($monitores)]->id,
                    'turno' => $linha->turno ?? 'MANHA',
                    'tipo_dia' => 'DIA_UTIL',
                    'status' => 'CONFIRMADA',
                    'observacoes' => $isSubstituto ? 'Substituição operacional homologada pela coordenação.' : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        Escala::insert($escalaRows);
    }

    /**
     * Gera um CPF matematicamente válido de 11 dígitos a partir de uma semente inteira.
     */
    public static function generateValidCpf(int $seed): string
    {
        $base = sprintf('%09d', (123456700 + ($seed * 7919)) % 899999999 + 100000000);
        if (preg_match('/^(\d)\1{8}$/', $base)) {
            $base = '345678912';
        }

        $digits = array_map('intval', str_split($base));

        // 1º dígito verificador
        $sum1 = 0;
        for ($i = 0, $weight = 10; $i < 9; $i++, $weight--) {
            $sum1 += $digits[$i] * $weight;
        }
        $rem1 = $sum1 % 11;
        $d1 = $rem1 < 2 ? 0 : 11 - $rem1;
        $digits[9] = $d1;

        // 2º dígito verificador
        $sum2 = 0;
        for ($i = 0, $weight = 11; $i < 10; $i++, $weight--) {
            $sum2 += $digits[$i] * $weight;
        }
        $rem2 = $sum2 % 11;
        $d2 = $rem2 < 2 ? 0 : 11 - $rem2;
        $digits[10] = $d2;

        return implode('', $digits);
    }
}
