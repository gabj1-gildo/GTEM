{{-- Termo de Transporte Escolar — Modelo A (institucional azul). Compatível com barryvdh/laravel-dompdf (CSS 2.1: tabelas + position:absolute). --}}
@php
    $ponte = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents(resource_path('svg/termo-ponte.svg')));
    $check = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents(resource_path('svg/termo-check.svg')));
    $a = $termo['aluno'];
    $r = $termo['responsavel'];
    $at = $termo['atendimento'];
    $docs = $termo['documentos_solicitados'] ?? (
        ($termo['solicitacao'] ?? 'Matrícula') === 'Rematrícula'
            ? ($cfg['documentos_rematricula'] ?? ['Declaração escolar', 'Comprovante de endereço'])
            : ($cfg['documentos_matricula'] ?? ['Certidão de nascimento', 'Comprovante de endereço', 'Declaração escolar'])
    );
    $subtitulo = ($termo['solicitacao'] ?? 'Matrícula') === 'Rematrícula'
        ? 'Solicitação de rematrícula'
        : $cfg['subtitulo'];
    $rodape = $cfg['rodape_prefixo'] . '  |  ' . $termo['protocolo'] . (!empty($termo['versao']) ? '  |  Versão ' . $termo['versao'] : '');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Termo de Transporte Escolar {{ $termo['ano_letivo'] }} — {{ $a['nome'] }}</title>
<style>
    @page { margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Helvetica, sans-serif; color: #1f2f4a; font-size: 8.5pt; }
    table { border-collapse: collapse; }
    .page { position: relative; width: 595pt; height: 838pt; overflow: hidden; page-break-after: always; background: #fff; }
    .page.last { page-break-after: auto; }

    /* ---------- cabeçalho ---------- */
    .hdr { position: absolute; top: 0; left: 0; width: 595pt; background: #12294d; overflow: hidden; }
    .hdr-p1 { height: 104pt; }
    .hdr-p2 { height: 104pt; }
    .hdr img.ponte { position: absolute; left: 0; width: 595pt; height: 62pt; }
    .hdr-p1 img.ponte { top: 54pt; }
    .hdr-p2 img.ponte { top: 54pt; }
    .kicker { position: absolute; left: 39pt; top: 14pt; font-size: 6.9pt; font-weight: bold; letter-spacing: 1.9pt; color: #7fd6d6; text-transform: uppercase; }
    .sec    { position: absolute; left: 39pt; top: 24pt; font-size: 6.6pt; letter-spacing: 1.5pt; color: #9fb0cc; text-transform: uppercase; }
    .h1     { position: absolute; left: 38pt; top: 36pt; font-size: 21.5pt; font-weight: bold; color: #fff; }
    .h1-sub { position: absolute; left: 250pt; top: 46pt; font-size: 10.5pt; color: #b8c7e0; }
    .ano    { position: absolute; left: 466pt; top: 15pt; width: 89pt; height: 38pt; background: #14a3a3; border-radius: 7pt; text-align: center; color: #fff; }
    .ano .l { margin-top: 7pt; font-size: 5.6pt; font-weight: bold; letter-spacing: 1.8pt; }
    .ano .n { margin-top: 1pt; font-size: 17pt; font-weight: bold; }
    .legenda { position: absolute; right: 41pt; top: 97.5pt; font-size: 4.4pt; font-weight: bold; letter-spacing: 1pt; color: #a9d6da; text-transform: uppercase; }

    .hdr2-kicker { position: absolute; left: 39pt; top: 24pt; font-size: 6.8pt; font-weight: bold; letter-spacing: 2.2pt; color: #14a3a3; text-transform: uppercase; }
    .hdr2-title  { position: absolute; left: 38pt; top: 36pt; font-size: 21.5pt; font-weight: bold; color: #fff; }
    .hdr2-right  { position: absolute; right: 41pt; top: 22pt; text-align: right; font-size: 6.8pt; color: #8fa3c4; line-height: 10.5pt; }
    .hdr2-right b { font-size: 8.4pt; color: #fff; }

    /* ---------- cartão protocolo ---------- */
    .proto { position: absolute; top: 118pt; left: 39pt; width: 517pt; height: 51pt; background: #fff; border: 0.6pt solid #dde5ee; border-radius: 9pt; }
    .proto td { padding: 0 15pt; vertical-align: middle; height: 51pt; }
    .proto td + td { border-left: 0.8pt solid #dde5ee; }

    /* ---------- campos ---------- */
    .lbl { font-size: 5.6pt; font-weight: bold; letter-spacing: 1.1pt; color: #7c8a9d; text-transform: uppercase; }
    .val { margin-top: 2.5pt; font-size: 9.1pt; font-weight: bold; color: #12294d; }
    .body { position: absolute; top: 184pt; left: 39pt; width: 517pt; }
    .sh { width: 517pt; margin-top: 14pt; margin-bottom: 6pt; }
    .sh:first-child { margin-top: 0; }
    .sh td { vertical-align: middle; }
    .sh .num { width: 16pt; height: 16pt; background: #14a3a3; color: #fff; border-radius: 8pt; text-align: center; font-weight: bold; font-size: 9pt; line-height: 12.6pt; }
    .sh .tt  { padding-left: 9pt; padding-right: 10pt; font-size: 11.8pt; font-weight: bold; color: #12294d; white-space: nowrap; }
    .sh .ln  { width: 100%; }
    .sh .ln-line { border-top: 0.7pt solid #dde5ee; width: 100%; height: 0; margin-top: 2pt; }
    .card { background: #f3f6fa; border: 0.7pt solid #dde5ee; border-radius: 6pt; padding: 2pt 15pt; }
    .card table { width: 100%; }
    .card td { padding: 4.5pt 0 3.8pt 0; vertical-align: top; }
    .card tr + tr td { border-top: 0.6pt solid #dde5ee; }
    .card td.c1 { width: 50%; padding-right: 10pt; }

    /* ---------- seção 4: documentos solicitados ---------- */
    .docs-card { background: #e6f6f6; border: 0.7pt solid #b9e4e4; border-left: 3.2pt solid #14a3a3; border-radius: 6pt; padding: 7pt 14pt 6pt 14pt; }
    .docs-card table { width: 100%; }
    .docs-card td.doc-item { vertical-align: middle; padding: 3pt 8pt 3pt 0; }
    .docs-card .doc-box { position: relative; padding-left: 20pt; }
    .docs-card img.ck { position: absolute; left: 0; top: 3pt; width: 14pt; height: 14pt; }
    .docs-card .doc-lbl { font-size: 5.4pt; font-weight: bold; letter-spacing: 1pt; color: #0f8a8a; text-transform: uppercase; }
    .docs-card .doc-val { margin-top: 1pt; font-size: 8.8pt; font-weight: bold; color: #12294d; }
    .docs-card .doc-sub { margin-top: 5pt; padding-top: 4pt; border-top: 0.6pt solid #c5e8e8; font-size: 6.8pt; color: #0f6e6e; }

    .obs { margin-top: 10pt; background: #fff; border: 0.7pt solid #dde5ee; border-radius: 6pt; padding: 6pt 15pt; }
    .obs .txt { margin-top: 3pt; font-size: 8.4pt; }

    /* ---------- rodapé ---------- */
    .foot { position: absolute; left: 39pt; width: 517pt; top: 800pt; border-top: 0.6pt solid #dde5ee; padding-top: 6pt; font-size: 6.8pt; color: #8a95a5; }
    .foot .pg { text-align: right; }

    /* ---------- página 2 ---------- */
    .rules { position: absolute; top: 112pt; left: 39pt; width: 517pt; }
    .rules td { vertical-align: top; padding-bottom: 4.1pt; font-size: 8.1pt; line-height: 10.3pt; color: #1f2f4a; }
    .rules td.n { width: 27pt; }
    .rules .b { width: 13pt; height: 13pt; background: #14a3a3; color: #fff; border-radius: 6.5pt; text-align: center; font-size: 7pt; font-weight: bold; line-height: 10.2pt; }
    .sign { margin-top: 5pt; background: #f3f6fa; border: 0.7pt solid #dde5ee; border-radius: 8pt; padding: 8pt 17pt 7pt 17pt; height: 59pt; }
    .sign .line { margin-top: 22pt; width: 245pt; border-top: 0.8pt solid #12294d; }
    .sign .nm { margin-top: 2pt; font-size: 8.6pt; font-weight: bold; color: #12294d; }
    .sign .cp { font-size: 6.6pt; color: #8a95a5; }
    .gov { position: absolute; left: 286pt; top: 11pt; width: 203pt; height: 37pt; background: #fff; border: 0.9pt solid #14a3a3; border-left: 3pt solid #14a3a3; border-radius: 4pt; padding: 7pt 10pt; }
    .gov .lbl { color: #0f8a8a; letter-spacing: 1.3pt; }
    .gov .tx  { margin-top: 4pt; font-size: 7.6pt; color: #12294d; }
    .cut { margin-top: 5pt; width: 517pt; }
    .cut td { vertical-align: middle; padding: 0; }
    .cut .dash { width: 43%; }
    .cut .dash-line { border-top: 0.7pt dashed #8a95a5; width: 100%; height: 0; margin-top: 2.8pt; }
    .cut .t { width: 11%; text-align: center; padding: 0 8pt; font-size: 5.6pt; font-weight: bold; letter-spacing: 1.6pt; color: #8a95a5; white-space: nowrap; line-height: 9pt; }
    .cut .sc { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; line-height: 9pt; color: #8a95a5; width: 18pt; }
    .slip { margin-top: 4pt; background: #f3f6fa; border: 0.7pt solid #dde5ee; border-left: 3pt solid #14a3a3; border-radius: 6pt; padding: 7pt 12pt 6pt 12pt; }
    .slip table { width: 100%; }
    .slip .top td { vertical-align: top; padding-bottom: 4pt; }
    .slip .brand { font-size: 5.4pt; font-weight: bold; letter-spacing: 1.2pt; color: #0f8a8a; text-transform: uppercase; }
    .slip .ttl { font-size: 10.5pt; font-weight: bold; color: #12294d; }
    .slip .use { font-size: 5.2pt; font-weight: bold; letter-spacing: 1pt; color: #7c8a9d; padding-left: 12pt; vertical-align: bottom; }
    .slip .aut { text-align: right; }
    .slip .aut .l { font-size: 5.2pt; font-weight: bold; letter-spacing: 1.1pt; color: #0f8a8a; }
    .slip .aut .n { font-size: 10.5pt; font-weight: bold; color: #12294d; }
    .slip .f td { padding: 3.5pt 0 3pt 0; border-top: 0.6pt solid #dde5ee; vertical-align: top; }
    .slip .v { margin-top: 2pt; font-size: 7.8pt; font-weight: bold; color: #1f2f4a; }
    .slip .blank { margin-top: 11pt; width: 120pt; border-top: 0.5pt solid #8a95a5; }
    .slip .aut-sign-wrap { width: 160pt; }
    .slip .aut-sign-line { margin-top: 22pt; width: 160pt; border-top: 0.6pt solid #12294d; }
    .slip .aut-nm { margin-top: 2.5pt; width: 160pt; text-align: center; font-size: 7.2pt; font-weight: bold; color: #12294d; }
    .slip .aut-sub { font-size: 5.6pt; color: #7c8a9d; }
    .slip .date { text-align: left; margin-top: 13pt; font-size: 7.4pt; color: #1f2f4a; white-space: nowrap; }
</style>
</head>
<body>

{{-- ================= PÁGINA 1 ================= --}}
<div class="page">
    <div class="hdr hdr-p1">
        <div class="kicker">{{ $cfg['orgao'] }} &nbsp;·&nbsp; {{ $cfg['uf'] }}</div>
        <div class="sec">{{ $cfg['secretaria'] }}</div>
        <div class="h1">{{ $cfg['titulo'] }}</div>
        <div class="h1-sub">{{ $subtitulo }}</div>
        <div class="ano"><div class="l">ANO LETIVO</div><div class="n">{{ $termo['ano_letivo'] }}</div></div>
        <img class="ponte" src="{{ $ponte }}" alt="">
        <div class="legenda">{{ $cfg['legenda_ponte'] }}</div>
    </div>

    <div class="proto">
        <table width="100%"><tr>
            <td style="width:{{ !empty($termo['versao']) ? '46%' : '52%' }}"><div class="lbl">Protocolo</div><div class="val" style="font-size:8.8pt">{{ $termo['protocolo'] }}</div></td>
            @if(!empty($termo['versao']))
                <td style="width:12%"><div class="lbl">Versão</div><div class="val">{{ $termo['versao'] }}</div></td>
            @endif
            <td style="width:26%; white-space:nowrap"><div class="lbl">Solicitação</div><div class="val" style="font-size:8.8pt">{{ $termo['solicitacao'] }}</div></td>
            <td style="width:22%; white-space:nowrap"><div class="lbl">Preparado em</div><div class="val" style="font-size:8.8pt">{{ $termo['preparado_em'] }}</div></td>
        </tr></table>
    </div>

    <div class="body">
        {{-- 1 --}}
        <table class="sh"><tr><td><div class="num">1</div></td><td class="tt">Dados do aluno</td><td class="ln"><div class="ln-line"></div></td></tr></table>
        <div class="card"><table>
            <tr><td colspan="2"><div class="lbl">Aluno</div><div class="val">{{ $a['nome'] }}</div></td></tr>
            <tr><td class="c1"><div class="lbl">Nascimento</div><div class="val">{{ $a['nascimento'] }}</div></td>
                <td><div class="lbl">CPF do aluno</div><div class="val">{{ $a['cpf'] }}</div></td></tr>
            <tr><td class="c1"><div class="lbl">Sexo</div><div class="val">{{ $a['sexo'] }}</div></td>
                <td><div class="lbl">Cor declarada</div><div class="val">{{ $a['cor'] }}</div></td></tr>
            <tr><td class="c1"><div class="lbl">Pai</div><div class="val">{{ $a['pai'] }}</div></td>
                <td><div class="lbl">Mãe</div><div class="val">{{ $a['mae'] }}</div></td></tr>
            <tr><td colspan="2"><div class="lbl">Endereço</div><div class="val">{{ $a['endereco'] }}</div></td></tr>
        </table></div>

        {{-- 2 --}}
        <table class="sh"><tr><td><div class="num">2</div></td><td class="tt">Identificação do responsável</td><td class="ln"><div class="ln-line"></div></td></tr></table>
        <div class="card"><table>
            <tr><td colspan="2"><div class="lbl">Responsável</div><div class="val">{{ $r['nome'] }}</div></td></tr>
            <tr><td class="c1"><div class="lbl">CPF do responsável</div><div class="val">{{ $r['cpf'] ?? 'Não informado' }}</div></td>
                <td><div class="lbl">Vínculo declarado</div><div class="val">{{ $r['vinculo'] }}</div></td></tr>
            <tr><td class="c1"><div class="lbl">Telefone</div><div class="val">{{ $r['telefone'] }}</div></td>
                <td><div class="lbl">Segundo telefone</div><div class="val">{{ $r['telefone2'] }}</div></td></tr>
        </table></div>

        {{-- 3 --}}
        <table class="sh"><tr><td><div class="num">3</div></td><td class="tt">Atendimento solicitado</td><td class="ln"><div class="ln-line"></div></td></tr></table>
        <div class="card"><table>
            <tr><td colspan="2"><div class="lbl">Escola</div><div class="val">{{ $at['escola'] }}</div></td></tr>
            <tr><td class="c1"><div class="lbl">Série / turno</div><div class="val">{{ $at['serie_turno'] }}</div></td>
                <td><div class="lbl">Período</div><div class="val">{{ $at['periodo'] }}</div></td></tr>
            <tr><td class="c1"><div class="lbl">Linha de transporte</div><div class="val">{{ $at['linha'] }}</div></td>
                <td><div class="lbl">Ponto de embarque</div><div class="val">{{ $at['ponto_embarque'] ?? 'Conforme itinerário da linha' }}</div></td></tr>
        </table></div>

        {{-- 4 --}}
        <table class="sh"><tr><td><div class="num">4</div></td><td class="tt">Documentos solicitados</td><td class="ln"><div class="ln-line"></div></td></tr></table>
        <div class="docs-card">
            <table>
                <tr>
                    @php $colWidth = count($docs) > 0 ? round(100 / count($docs), 2) : 100; @endphp
                    @foreach($docs as $idx => $docNome)
                        <td class="doc-item" style="width: {{ $colWidth }}%;">
                            <div class="doc-box">
                                <img class="ck" src="{{ $check }}" alt="">
                                <div class="doc-lbl">Obrigatório {{ $idx + 1 }}</div>
                                <div class="doc-val">{{ $docNome }}</div>
                            </div>
                        </td>
                    @endforeach
                </tr>
            </table>
            <div class="doc-sub">
                Modalidade <b>{{ $termo['solicitacao'] }}</b> &nbsp;·&nbsp; Apresentar cópias legíveis juntamente com este termo assinado ({{ $cfg['documentos_exigidos'] }})
            </div>
        </div>

        @if(!empty($termo['observacoes']))
            <div class="obs"><div class="lbl">Observações do responsável</div><div class="txt">{{ $termo['observacoes'] }}</div></div>
        @endif
    </div>

    <div class="foot"><table width="100%"><tr><td>{{ $rodape }}</td><td class="pg">Página 1 de 2</td></tr></table></div>
</div>

{{-- ================= PÁGINA 2 ================= --}}
<div class="page last">
    <div class="hdr hdr-p2">
        <div class="hdr2-kicker">{{ $cfg['titulo'] }}</div>
        <div class="hdr2-title">Regras de utilização</div>
        <div class="hdr2-right"><b>{{ $a['nome'] }}</b><br>Ano letivo {{ $termo['ano_letivo'] }}{{ !empty($termo['versao']) ? '  |  Versão ' . $termo['versao'] : '' }}<br>Protocolo {{ $termo['protocolo'] }}</div>
        <img class="ponte" src="{{ $ponte }}" alt="">
    </div>

    <div class="rules">
        <table width="100%">
            @foreach($cfg['regras'] as $i => $regra)
                <tr><td class="n"><div class="b">{{ $i + 1 }}</div></td><td>{{ $regra }}</td></tr>
            @endforeach
        </table>

        <div class="sign" style="position:relative">
            <div class="lbl" style="color:#14a3a3;letter-spacing:1.6pt">Assinatura</div>
            <div class="line"></div>
            <div class="nm">{{ $r['nome'] }}</div>
            <div class="cp">Assinatura do pai, mãe ou responsável{{ !empty($r['cpf']) && $r['cpf'] !== 'Não informado' ? ' · CPF ' . $r['cpf'] : '' }}</div>
            <div class="gov"><div class="lbl">Assine pelo GOV.BR</div><div class="tx">{{ $cfg['gov_br'] }}</div></div>
        </div>

        <table class="cut"><tr>
            <td class="sc">&#9986;</td><td class="dash"><div class="dash-line"></div></td><td class="t">DESTAQUE AQUI</td><td class="dash"><div class="dash-line"></div></td>
        </tr></table>

        <div class="slip">
            <table class="top"><tr>
                <td><div class="brand">{{ $cfg['orgao'] }}</div><div class="ttl">{{ $cfg['titulo'] }}</div></td>
                <td class="use">USO DA SECRETARIA &nbsp;·&nbsp; APÓS APROVAÇÃO</td>
                <td class="aut"><div class="l">AUTORIZAÇÃO Nº</div><div class="n">{{ $termo['numero_autorizacao'] ?? ('0001 / ' . $termo['ano_letivo']) }}</div></td>
            </tr></table>
            <table class="f">
                <tr><td style="width:52%"><div class="lbl">Aluno</div><div class="v">{{ $a['nome'] }}</div></td>
                    <td><div class="lbl">Responsável</div><div class="v">{{ $r['nome'] }}{{ !empty($r['cpf']) && $r['cpf'] !== 'Não informado' ? ' (' . $r['cpf'] . ')' : '' }}</div></td></tr>
            </table>
            <table class="f">
                <tr><td style="width:44%"><div class="lbl">Escola</div><div class="v">{{ $at['escola'] }}</div></td>
                    <td style="width:36%"><div class="lbl">Série</div><div class="v">{{ $at['serie'] }}</div></td>
                    <td><div class="lbl">Turno</div><div class="v">{{ $at['turno'] }}</div></td></tr>
            </table>
            <table class="f">
                <tr><td><div class="lbl">Endereço</div><div class="v">{{ $a['endereco'] }}</div></td></tr>
            </table>
            <table class="f">
                <tr><td style="width:24%"><div class="lbl">Linha</div><div class="v" style="margin-top:5pt">{{ $at['linha'] ?? 'A definir' }}</div></td>
                    <td style="width:36%">
                        <div class="lbl">Autorização feita por</div>
                        <div class="aut-sign-wrap">
                            <div class="aut-sign-line"></div>
                            <div class="aut-nm">{{ $termo['autorizado_por'] ?? 'Servidor SEMED' }}</div>
                        </div>
                    </td>
                    <td><div class="lbl">Data</div><div class="date">Pirapora, _______ de ____________________ de {{ $termo['ano_letivo'] }}</div></td></tr>
            </table>
        </div>
    </div>

    <div class="foot"><table width="100%"><tr><td>{{ $rodape }}</td><td class="pg">Página 2 de 2</td></tr></table></div>
</div>

</body>
</html>
