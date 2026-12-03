<script setup lang="ts">
import { computed } from 'vue';
import checkUrl from '../../../svg/termo-check.svg';
import ponteUrl from '../../../svg/termo-ponte.svg';

export interface TermoTransportePayload {
    protocolo: string;
    numero_autorizacao?: string;
    autorizado_por?: string;
    ano_letivo: string;
    versao?: string | null;
    solicitacao: string;
    preparado_em: string;
    aluno: {
        nome: string;
        nascimento: string;
        cpf: string;
        cor: string;
        sexo: string;
        pai: string;
        mae: string;
        endereco: string;
    };
    responsavel: {
        nome: string;
        cpf?: string;
        vinculo: string;
        telefone: string;
        telefone2: string;
    };
    atendimento: {
        escola: string;
        serie: string;
        turno: string;
        serie_turno: string;
        periodo: string;
        linha: string;
        ponto_embarque?: string;
    };
    documentos_solicitados?: string[];
    observacoes?: string | null;
}

export interface TermoTransporteConfig {
    orgao: string;
    uf: string;
    secretaria: string;
    titulo: string;
    subtitulo: string;
    legenda_ponte: string;
    rodape_prefixo: string;
    documentos_exigidos: string;
    documentos_matricula?: string[];
    documentos_rematricula?: string[];
    aviso?: string;
    gov_br: string;
    regras: string[];
}

const props = defineProps<{
    termo: TermoTransportePayload;
    config: TermoTransporteConfig;
}>();

const a = computed(() => props.termo.aluno);
const r = computed(() => props.termo.responsavel);
const at = computed(() => props.termo.atendimento);

const subtitulo = computed(() =>
    props.termo.solicitacao === 'Rematrícula' ? 'Solicitação de rematrícula' : props.config.subtitulo
);

const documentosSolicitados = computed(() => {
    if (props.termo.documentos_solicitados && props.termo.documentos_solicitados.length > 0) {
        return props.termo.documentos_solicitados;
    }
    if (props.termo.solicitacao === 'Rematrícula') {
        return props.config.documentos_rematricula ?? ['Declaração escolar', 'Comprovante de endereço'];
    }
    return props.config.documentos_matricula ?? [
        'Certidão de nascimento',
        'Comprovante de endereço',
        'Declaração escolar',
    ];
});

const rodape = computed(
    () =>
        `${props.config.rodape_prefixo}  |  ${props.termo.protocolo}` +
        (props.termo.versao ? `  |  Versão ${props.termo.versao}` : '')
);
</script>

<template>
    <div class="tt">
        <!-- ================= PÁGINA 1 ================= -->
        <section class="tt-page">
            <header class="tt-hdr tt-hdr--p1">
                <div class="tt-kicker">{{ config.orgao }} &nbsp;·&nbsp; {{ config.uf }}</div>
                <div class="tt-sec">{{ config.secretaria }}</div>
                <h1 class="tt-h1">{{ config.titulo }}</h1>
                <div class="tt-h1sub">{{ subtitulo }}</div>
                <div class="tt-ano">
                    <span class="l">ANO LETIVO</span>
                    <span class="n">{{ termo.ano_letivo }}</span>
                </div>
                <img class="tt-ponte" :src="ponteUrl" alt="" />
                <div class="tt-legenda">{{ config.legenda_ponte }}</div>
            </header>

            <div class="tt-proto">
                <div class="cell grow">
                    <div class="lbl">Protocolo</div>
                    <div class="val">{{ termo.protocolo }}</div>
                </div>
                <div v-if="termo.versao" class="cell">
                    <div class="lbl">Versão</div>
                    <div class="val">{{ termo.versao }}</div>
                </div>
                <div class="cell">
                    <div class="lbl">Solicitação</div>
                    <div class="val">{{ termo.solicitacao }}</div>
                </div>
                <div class="cell">
                    <div class="lbl">Preparado em</div>
                    <div class="val">{{ termo.preparado_em }}</div>
                </div>
            </div>

            <div class="tt-body">
                <div class="tt-sh">
                    <span class="num">1</span>
                    <span class="tt">Dados do aluno</span>
                    <span class="ln"></span>
                </div>
                <div class="tt-card">
                    <div class="row">
                        <div class="f full">
                            <div class="lbl">Aluno</div>
                            <div class="val">{{ a.nome }}</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="f">
                            <div class="lbl">Nascimento</div>
                            <div class="val">{{ a.nascimento }}</div>
                        </div>
                        <div class="f">
                            <div class="lbl">CPF do aluno</div>
                            <div class="val">{{ a.cpf }}</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="f">
                            <div class="lbl">Sexo</div>
                            <div class="val">{{ a.sexo }}</div>
                        </div>
                        <div class="f">
                            <div class="lbl">Cor declarada</div>
                            <div class="val">{{ a.cor }}</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="f">
                            <div class="lbl">Pai</div>
                            <div class="val">{{ a.pai }}</div>
                        </div>
                        <div class="f">
                            <div class="lbl">Mãe</div>
                            <div class="val">{{ a.mae }}</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="f full">
                            <div class="lbl">Endereço</div>
                            <div class="val">{{ a.endereco }}</div>
                        </div>
                    </div>
                </div>

                <div class="tt-sh">
                    <span class="num">2</span>
                    <span class="tt">Identificação do responsável</span>
                    <span class="ln"></span>
                </div>
                <div class="tt-card">
                    <div class="row">
                        <div class="f full">
                            <div class="lbl">Responsável</div>
                            <div class="val">{{ r.nome }}</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="f">
                            <div class="lbl">CPF do responsável</div>
                            <div class="val">{{ r.cpf || 'Não informado' }}</div>
                        </div>
                        <div class="f">
                            <div class="lbl">Vínculo declarado</div>
                            <div class="val">{{ r.vinculo }}</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="f">
                            <div class="lbl">Telefone</div>
                            <div class="val">{{ r.telefone }}</div>
                        </div>
                        <div class="f">
                            <div class="lbl">Segundo telefone</div>
                            <div class="val">{{ r.telefone2 }}</div>
                        </div>
                    </div>
                </div>

                <div class="tt-sh">
                    <span class="num">3</span>
                    <span class="tt">Atendimento solicitado</span>
                    <span class="ln"></span>
                </div>
                <div class="tt-card">
                    <div class="row">
                        <div class="f full">
                            <div class="lbl">Escola</div>
                            <div class="val">{{ at.escola }}</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="f">
                            <div class="lbl">Série / turno</div>
                            <div class="val">{{ at.serie_turno }}</div>
                        </div>
                        <div class="f">
                            <div class="lbl">Período</div>
                            <div class="val">{{ at.periodo }}</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="f">
                            <div class="lbl">Linha de transporte</div>
                            <div class="val">{{ at.linha }}</div>
                        </div>
                        <div class="f">
                            <div class="lbl">Ponto de embarque</div>
                            <div class="val">{{ at.ponto_embarque || 'Conforme itinerário da linha' }}</div>
                        </div>
                    </div>
                </div>

                <div class="tt-sh">
                    <span class="num">4</span>
                    <span class="tt">Documentos solicitados</span>
                    <span class="ln"></span>
                </div>
                <div class="tt-docs-card">
                    <div class="tt-docs-grid">
                        <div v-for="(docNome, idx) in documentosSolicitados" :key="idx" class="tt-doc-item">
                            <img class="ck" :src="checkUrl" alt="" />
                            <div>
                                <div class="doc-lbl">Obrigatório {{ idx + 1 }}</div>
                                <div class="doc-val">{{ docNome }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="tt-docs-sub">
                        Modalidade <b>{{ termo.solicitacao }}</b> &nbsp;·&nbsp; Apresentar cópias legíveis juntamente com este termo assinado ({{ config.documentos_exigidos }})
                    </div>
                </div>

                <div v-if="termo.observacoes" class="tt-obs">
                    <div class="lbl">Observações do responsável</div>
                    <div class="txt">{{ termo.observacoes }}</div>
                </div>
            </div>

            <footer class="tt-foot">
                <span>{{ rodape }}</span>
                <span>Página 1 de 2</span>
            </footer>
        </section>

        <!-- ================= PÁGINA 2 ================= -->
        <section class="tt-page">
            <header class="tt-hdr tt-hdr--p2">
                <div class="tt-kicker2">{{ config.titulo }}</div>
                <h1 class="tt-title2">Regras de utilização</h1>
                <div class="tt-right2">
                    <b>{{ a.nome }}</b>
                    <span>
                        Ano letivo {{ termo.ano_letivo }}
                        <template v-if="termo.versao">  |  Versão {{ termo.versao }}</template>
                    </span>
                    <span>Protocolo {{ termo.protocolo }}</span>
                </div>
                <img class="tt-ponte" :src="ponteUrl" alt="" />
            </header>

            <div class="tt-rules">
                <ol>
                    <li v-for="(regra, i) in config.regras" :key="i">
                        <span class="b">{{ i + 1 }}</span>
                        <span>{{ regra }}</span>
                    </li>
                </ol>

                <div class="tt-sign">
                    <div class="left">
                        <div class="lbl teal">Assinatura</div>
                        <div class="line"></div>
                        <div class="nm">{{ r.nome }}</div>
                        <div class="cp">
                            Assinatura do pai, mãe ou responsável<template v-if="r.cpf && r.cpf !== 'Não informado'"> &nbsp;·&nbsp; CPF {{ r.cpf }}</template>
                        </div>
                    </div>
                    <div class="gov">
                        <div class="lbl">Assine pelo GOV.BR</div>
                        <div class="tx">{{ config.gov_br }}</div>
                    </div>
                </div>

                <div class="tt-cut">
                    <span class="sc">&#9986;</span>
                    <span class="dash"></span>
                    <span class="t">DESTAQUE AQUI</span>
                    <span class="dash"></span>
                </div>

                <div class="tt-slip">
                    <div class="top">
                        <div>
                            <div class="brand">{{ config.orgao }}</div>
                            <div class="ttl">{{ config.titulo }}</div>
                        </div>
                        <div class="use">USO DA SECRETARIA &nbsp;·&nbsp; APÓS APROVAÇÃO</div>
                        <div class="aut">
                            <div class="l">AUTORIZAÇÃO Nº</div>
                            <div class="n">{{ termo.numero_autorizacao || `0001 / ${termo.ano_letivo}` }}</div>
                        </div>
                    </div>
                    <div class="f2">
                        <div>
                            <div class="lbl">Aluno</div>
                            <div class="v">{{ a.nome }}</div>
                        </div>
                        <div>
                            <div class="lbl">Responsável</div>
                            <div class="v">
                                {{ r.nome }}<template v-if="r.cpf && r.cpf !== 'Não informado'"> ({{ r.cpf }})</template>
                            </div>
                        </div>
                    </div>
                    <div class="f3">
                        <div>
                            <div class="lbl">Escola</div>
                            <div class="v">{{ at.escola }}</div>
                        </div>
                        <div>
                            <div class="lbl">Série</div>
                            <div class="v">{{ at.serie }}</div>
                        </div>
                        <div>
                            <div class="lbl">Turno</div>
                            <div class="v">{{ at.turno }}</div>
                        </div>
                    </div>
                    <div class="f1">
                        <div class="lbl">Endereço</div>
                        <div class="v">{{ a.endereco }}</div>
                    </div>
                    <div class="f3b">
                        <div>
                            <div class="lbl">Linha</div>
                            <div class="v" style="margin-top: 5pt">{{ at.linha || 'A definir' }}</div>
                        </div>
                        <div>
                            <div class="lbl">Autorização feita por</div>
                            <div class="aut-sign-wrap">
                                <div class="aut-sign-line"></div>
                                <div class="aut-nm">{{ termo.autorizado_por || 'Servidor SEMED' }}</div>
                            </div>
                        </div>
                        <div>
                            <div class="lbl">Data</div>
                            <div class="date">Pirapora, _______ de ____________________ de {{ termo.ano_letivo }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <footer class="tt-foot">
                <span>{{ rodape }}</span>
                <span>Página 2 de 2</span>
            </footer>
        </section>
    </div>
</template>

<style scoped>
.tt { --navy:#12294d; --teal:#14a3a3; --teal-d:#0f8a8a; --card:#f3f6fa; --bord:#dde5ee; --label:#7c8a9d; --muted:#8a95a5; --txt:#1f2f4a;
      font-family: Helvetica, Arial, sans-serif; color: var(--txt); font-size: 8.5pt; }
.tt * { box-sizing: border-box; }
.tt-page { position: relative; width: 595pt; height: 838pt; margin: 0 auto 16pt; background: #fff; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.18); }
.lbl { font-size: 5.6pt; font-weight: 700; letter-spacing: 1.1pt; color: var(--label); text-transform: uppercase; }
.lbl.teal { color: var(--teal); letter-spacing: 1.6pt; }
.val { margin-top: 2.5pt; font-size: 9.1pt; font-weight: 700; color: var(--navy); }
.val.sm { font-size: 8.4pt; }

/* cabeçalho */
.tt-hdr { position: absolute; inset: 0 0 auto 0; background: var(--navy); color: #fff; overflow: hidden; }
.tt-hdr--p1 { height: 104pt; } .tt-hdr--p2 { height: 104pt; }
.tt-ponte { position: absolute; left: 0; width: 595pt; height: 62pt; }
.tt-hdr--p1 .tt-ponte { top: 54pt; } .tt-hdr--p2 .tt-ponte { top: 54pt; }
.tt-kicker { position: absolute; left: 39pt; top: 14pt; font-size: 6.9pt; font-weight: 700; letter-spacing: 1.9pt; color: #7fd6d6; text-transform: uppercase; }
.tt-sec { position: absolute; left: 39pt; top: 24pt; font-size: 6.6pt; letter-spacing: 1.5pt; color: #9fb0cc; text-transform: uppercase; }
.tt-h1 { position: absolute; left: 38pt; top: 34pt; margin: 0; font-size: 21.5pt; line-height: 1.2; font-weight: 700; }
.tt-h1sub { position: absolute; left: 250pt; top: 46pt; font-size: 10.5pt; color: #b8c7e0; }
.tt-ano { position: absolute; left: 466pt; top: 15pt; width: 89pt; height: 38pt; background: var(--teal); border-radius: 7pt; display: flex; flex-direction: column; align-items: center; justify-content: center; }
.tt-ano .l { font-size: 5.6pt; font-weight: 700; letter-spacing: 1.8pt; }
.tt-ano .n { font-size: 17pt; font-weight: 700; line-height: 1.1; }
.tt-legenda { position: absolute; right: 41pt; top: 97.5pt; font-size: 4.4pt; font-weight: 700; letter-spacing: 1pt; color: #a9d6da; text-transform: uppercase; }
.tt-kicker2 { position: absolute; left: 39pt; top: 24pt; font-size: 6.8pt; font-weight: 700; letter-spacing: 2.2pt; color: var(--teal); text-transform: uppercase; }
.tt-title2 { position: absolute; left: 38pt; top: 34pt; margin: 0; font-size: 21.5pt; font-weight: 700; line-height: 1.2; }
.tt-right2 { position: absolute; right: 41pt; top: 22pt; text-align: right; font-size: 6.8pt; color: #8fa3c4; line-height: 10.5pt; display: flex; flex-direction: column; }
.tt-right2 b { font-size: 8.4pt; color: #fff; }

/* cartão protocolo */
.tt-proto { position: absolute; top: 118pt; left: 39pt; width: 517pt; height: 51pt; display: flex; background: #fff; border: .6pt solid var(--bord); border-radius: 9pt; box-shadow: 0 1.5pt 0 #dfe6ef; }
.tt-proto .cell { padding: 0 15pt; display: flex; flex-direction: column; justify-content: center; }
.tt-proto .cell + .cell { border-left: .8pt solid var(--bord); }
.tt-proto .cell.grow { flex: 1; } .tt-proto .val { font-size: 8.8pt; } .tt-proto .val.sm { font-size: 8.4pt; }

/* corpo p1 */
.tt-body { position: absolute; top: 184pt; left: 39pt; width: 517pt; }
.tt-sh { display: flex; align-items: center; margin: 14pt 0 6pt; } .tt-sh:first-child { margin-top: 0; }
.tt-sh .num { width: 16pt; height: 16pt; border-radius: 50%; background: var(--teal); color: #fff; font-weight: 700; font-size: 9pt; display: flex; align-items: center; justify-content: center; line-height: 1; }
.tt-sh .tt { padding: 0 10pt 0 9pt; font-size: 11.8pt; font-weight: 700; color: var(--navy); white-space: nowrap; }
.tt-sh .ln { flex: 1; border-top: .7pt solid var(--bord); }
.tt-card { background: var(--card); border: .7pt solid var(--bord); border-radius: 6pt; padding: 2pt 15pt; }
.tt-card .row { display: flex; padding: 4.5pt 0 3.8pt; } .tt-card .row + .row { border-top: .6pt solid var(--bord); }
.tt-card .f { width: 50%; padding-right: 10pt; } .tt-card .f.full { width: 100%; padding-right: 0; }

/* seção 4: documentos solicitados */
.tt-docs-card { background: #e6f6f6; border: .7pt solid #b9e4e4; border-left: 3.2pt solid var(--teal); border-radius: 6pt; padding: 7pt 14pt 6pt; }
.tt-docs-grid { display: flex; gap: 12pt; align-items: center; }
.tt-doc-item { flex: 1; display: flex; align-items: center; gap: 6pt; padding: 2pt 0; }
.tt-doc-item .ck { width: 14pt; height: 14pt; flex: none; }
.tt-doc-item .doc-lbl { font-size: 5.4pt; font-weight: 700; letter-spacing: 1pt; color: var(--teal-d); text-transform: uppercase; }
.tt-doc-item .doc-val { margin-top: 1pt; font-size: 8.8pt; font-weight: 700; color: var(--navy); }
.tt-docs-sub { margin-top: 5pt; padding-top: 4pt; border-top: .6pt solid #c5e8e8; font-size: 6.8pt; color: #0f6e6e; }

.tt-obs { margin-top: 10pt; background: #fff; border: .7pt solid var(--bord); border-radius: 6pt; padding: 6pt 15pt; } .tt-obs .txt { margin-top: 3pt; font-size: 8.4pt; }

/* rodapé */
.tt-foot { position: absolute; left: 39pt; top: 800pt; width: 517pt; border-top: .6pt solid var(--bord); padding-top: 6pt; font-size: 6.8pt; color: var(--muted); display: flex; justify-content: space-between; }

/* p2 */
.tt-rules { position: absolute; top: 112pt; left: 39pt; width: 517pt; }
.tt-rules ol { list-style: none; margin: 0; padding: 0; }
.tt-rules li { display: flex; gap: 14pt; padding-bottom: 4.1pt; font-size: 8.1pt; line-height: 10.3pt; }
.tt-rules .b { flex: none; width: 13pt; height: 13pt; margin-right: 0; border-radius: 50%; background: var(--teal); color: #fff; font-size: 7pt; font-weight: 700; display: flex; align-items: center; justify-content: center; line-height: 1; }
.tt-sign { position: relative; margin-top: 5pt; height: 59pt; background: var(--card); border: .7pt solid var(--bord); border-radius: 8pt; padding: 8pt 17pt 7pt; }
.tt-sign .line { margin-top: 22pt; width: 245pt; border-top: .8pt solid var(--navy); }
.tt-sign .nm { margin-top: 2pt; font-size: 8.6pt; font-weight: 700; color: var(--navy); } .tt-sign .cp { font-size: 6.6pt; color: var(--muted); }
.tt-sign .gov { position: absolute; left: 286pt; top: 11pt; width: 203pt; height: 37pt; background: #fff; border: .9pt solid var(--teal); border-left: 3pt solid var(--teal); border-radius: 4pt; padding: 7pt 10pt; }
.tt-sign .gov .lbl { color: var(--teal-d); letter-spacing: 1.3pt; } .tt-sign .gov .tx { margin-top: 4pt; font-size: 7.6pt; color: var(--navy); }
.tt-cut { display: flex; align-items: center; margin-top: 5pt; color: var(--muted); }
.tt-cut .sc { width: 18pt; font-size: 9pt; display: flex; align-items: center; } .tt-cut .dash { flex: 1; border-top: .7pt dashed var(--muted); }
.tt-cut .t { padding: 0 8pt; font-size: 5.6pt; font-weight: 700; letter-spacing: 1.6pt; white-space: nowrap; }
.tt-slip { margin-top: 4pt; background: var(--card); border: .7pt solid var(--bord); border-left: 3pt solid var(--teal); border-radius: 6pt; padding: 7pt 12pt 6pt; }
.tt-slip .top { display: flex; align-items: flex-end; padding-bottom: 4pt; }
.tt-slip .top .use { flex: 1; padding-left: 12pt; font-size: 5.2pt; font-weight: 700; letter-spacing: 1pt; color: var(--label); }
.tt-slip .brand { font-size: 5.4pt; font-weight: 700; letter-spacing: 1.2pt; color: var(--teal-d); text-transform: uppercase; }
.tt-slip .ttl { font-size: 10.5pt; font-weight: 700; color: var(--navy); }
.tt-slip .aut { text-align: right; } .tt-slip .aut .l { font-size: 5.2pt; font-weight: 700; letter-spacing: 1.1pt; color: var(--teal-d); } .tt-slip .aut .n { font-size: 10.5pt; font-weight: 700; color: var(--navy); }
.tt-slip .f1, .tt-slip .f2, .tt-slip .f3, .tt-slip .f3b { padding: 3.5pt 0 3pt; border-top: .6pt solid var(--bord); }
.tt-slip .f2, .tt-slip .f3, .tt-slip .f3b { display: grid; }
.tt-slip .f2 { grid-template-columns: 52% 48%; } .tt-slip .f3 { grid-template-columns: 44% 36% 20%; } .tt-slip .f3b { grid-template-columns: 24% 36% 40%; }
.tt-slip .v { margin-top: 2pt; font-size: 7.8pt; font-weight: 700; color: var(--txt); }
.tt-slip .blank { margin-top: 11pt; width: 120pt; border-top: .5pt solid var(--muted); }
.tt-slip .aut-sign-wrap { width: 160pt; }
.tt-slip .aut-sign-line { margin-top: 22pt; width: 160pt; border-top: .6pt solid var(--navy); }
.tt-slip .aut-nm { margin-top: 2.5pt; width: 160pt; text-align: center; font-size: 7.2pt; font-weight: 700; color: var(--navy); }
.tt-slip .date { margin-top: 13pt; text-align: left; font-size: 7.4pt; color: var(--txt); white-space: nowrap; }

@page { size: A4; margin: 0; }
@media print {
  .tt-page { margin: 0; box-shadow: none; page-break-after: always; }
  .tt-page:last-child { page-break-after: auto; }
  .tt-hdr, .tt-ano, .tt-card, .tt-docs-card, .tt-sign, .tt-slip, .tt-rules .b, .tt-sh .num { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
