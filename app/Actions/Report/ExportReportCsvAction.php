<?php

namespace App\Actions\Report;

use App\Models\MatriculaTransporte;
use App\Models\OrdemManutencao;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportReportCsvAction
{
    public function __construct(
        protected GenerateSeteReportAction $seteAction
    ) {}

    public function execute(string $tipo = 'sete', ?Request $request = null): StreamedResponse
    {
        $request = $request ?? request();
        $user = $request->user() ?? auth()->user();

        if ($user?->role === 'gestor_frota' && !in_array($tipo, ['manutencoes', 'tce'], true)) {
            abort(403, 'Acesso restrito ao relatório de Custos e Manutenção da Frota.');
        }

        $anoLetivo = (int) ($request->input('ano_letivo') ?: session('ano_letivo_selecionado') ?: 2026);

        $filename = match ($tipo) {
            'sete' => "relatorio_sete_alunos_{$anoLetivo}.xlsx",
            'atendimento', 'fundeb' => "atendimento_rotas_e_escolas_{$anoLetivo}.xlsx",
            default => 'custos_e_manutencao_frota.xlsx',
        };

        $spreadsheet = $this->buildSpreadsheet($tipo, $request, $anoLetivo);

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 200, $headers);
    }

    private function buildSpreadsheet(string $tipo, Request $request, int $anoLetivo): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        if ($tipo === 'sete') {
            $sheet->setTitle('Relatório SETE');
            $headings = [
                'Nome do Aluno',
                'Data de Nascimento',
                'Sexo',
                'Cor',
                'Nome Responsável',
                'Grau de Parentesco',
                'Endereço Aluno',
                'Localização do Aluno',
                'Nível',
                'Turno',
            ];
            $this->writeRow($sheet, 1, $headings);

            $localizacaoFiltro = $request->input('localizacao');
            $alvoLocalizacao = !empty($localizacaoFiltro)
                ? (mb_strtoupper($localizacaoFiltro, 'UTF-8') === 'URBANA' ? 'Urbana' : 'Rural')
                : null;

            $rowNum = 2;
            $this->seteAction->buildQuery($request, $anoLetivo)
                ->chunk(100, function ($matriculas) use ($sheet, &$rowNum, $alvoLocalizacao) {
                    foreach ($matriculas as $m) {
                        $row = GenerateSeteReportAction::formatRow($m);

                        if ($alvoLocalizacao !== null && $row['localizacao_aluno'] !== $alvoLocalizacao) {
                            continue;
                        }

                        $this->writeRow($sheet, $rowNum++, [
                            $row['nome_aluno'],
                            $row['data_nascimento'],
                            $row['sexo'],
                            $row['cor'],
                            $row['nome_responsavel'],
                            $row['grau_parentesco'],
                            $row['endereco_aluno'],
                            $row['localizacao_aluno'],
                            $row['nivel'],
                            $row['turno'],
                        ]);
                    }
                });

            $this->styleWorksheet($sheet, count($headings), $rowNum - 1);
        } elseif (in_array($tipo, ['atendimento', 'fundeb'], true)) {
            $sheet->setTitle('Rotas e Escolas');
            $headings = [
                'ID Aluno',
                'Nome do Aluno',
                'Responsável',
                'Zona Residencial',
                'Escola',
                'Rede de Ensino',
                'Etapa',
                'Linha',
                'Turno',
                'Termo Autorização',
            ];
            $this->writeRow($sheet, 1, $headings);

            $rowNum = 2;
            MatriculaTransporte::with(['aluno.responsavel', 'escola', 'linha'])
                ->where('ano_letivo', $anoLetivo)
                ->where('status_vaga', 'ATIVA')
                ->chunk(100, function ($matriculas) use ($sheet, &$rowNum) {
                    foreach ($matriculas as $m) {
                        $this->writeRow($sheet, $rowNum++, [
                            (string) $m->aluno_id,
                            $m->aluno->nome ?? '',
                            $m->aluno->responsavel->nome ?? '',
                            $m->aluno->responsavel->zona ?? 'RURAL',
                            $m->escola->nome ?? '',
                            $m->escola->rede ?? 'MUNICIPAL',
                            $m->escola->etapa_ensino ?? 'FUNDAMENTAL',
                            $m->linha->nome ?? '',
                            $m->turno,
                            $m->numero_termo_anual,
                        ]);
                    }
                });

            $this->styleWorksheet($sheet, count($headings), $rowNum - 1);
        } else {
            $sheet->setTitle('Custos e Manutenção');
            $headings = [
                'Nº Ordem',
                'Data Serviço',
                'Patrimônio E-Contas',
                'Placa',
                'Modelo',
                'Fornecedor/Oficina',
                'Serviço Executado',
                'Tipo Manutenção',
                'Peças (R$)',
                'Serviços (R$)',
                'Valor Total (R$)',
            ];
            $this->writeRow($sheet, 1, $headings);

            $query = OrdemManutencao::with('veiculo')->orderBy('data_servico', 'desc');

            if ($request->filled('data_inicio')) {
                $query->where('data_servico', '>=', $request->input('data_inicio'));
            }
            if ($request->filled('data_fim')) {
                $query->where('data_servico', '<=', $request->input('data_fim'));
            }
            if ($request->filled('veiculo_id')) {
                $query->where('veiculo_id', $request->input('veiculo_id'));
            }

            $rowNum = 2;
            $query->chunk(100, function ($ordens) use ($sheet, &$rowNum) {
                foreach ($ordens as $o) {
                    $this->writeRow($sheet, $rowNum++, [
                        $o->numero_ordem ?? 'OS-'.$o->id,
                        $o->data_servico?->format('d/m/Y') ?? '',
                        $o->veiculo->e_contas ?? 'S/N',
                        $o->veiculo->placa ?? '',
                        $o->veiculo->modelo ?? '',
                        $o->oficina_fornecedor,
                        $o->servico_executado,
                        $o->tipo_manutencao,
                        number_format((float) $o->valor_pecas, 2, ',', '.'),
                        number_format((float) $o->valor_servicos, 2, ',', '.'),
                        number_format((float) $o->valor_total, 2, ',', '.'),
                    ]);
                }
            });

            $this->styleWorksheet($sheet, count($headings), $rowNum - 1);
        }

        return $spreadsheet;
    }

    private function writeRow($sheet, int $rowNum, array $values): void
    {
        foreach (array_values($values) as $colIndex => $val) {
            $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValueExplicit(
                "{$colLetter}{$rowNum}",
                (string) ($val ?? ''),
                DataType::TYPE_STRING
            );
        }
    }

    private function styleWorksheet($sheet, int $colCount, int $lastRow): void
    {
        $lastColLetter = Coordinate::stringFromColumnIndex($colCount);
        $headerRange = "A1:{$lastColLetter}1";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F2942'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        if ($lastRow >= 1) {
            $sheet->getStyle("A1:{$lastColLetter}{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);
            $sheet->setAutoFilter($headerRange);
        }

        for ($i = 1; $i <= $colCount; $i++) {
            $colLetter = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }
    }
}
