<script setup lang="ts">
import { useFormatters } from '@/Composables/useFormatters';
import type { FundebData, ReportTab, SeteData, TceData } from '@/types/report';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    activeTab: ReportTab;
    sete: SeteData | null;
    atendimento: FundebData | null;
    manutencoes: TceData;
}>();

const { formatCurrency, formatDate } = useFormatters();
const page = usePage<any>();

const operadorNome = computed(() => page.props.auth?.user?.name || 'Coordenação SEMED');

const dataHoraEmissao = computed(() => {
    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date());
});

const reportTitle = computed(() => {
    switch (props.activeTab) {
        case 'sete':
            return '1. RELATÓRIO SETE — EXPORTAÇÃO NOMINAL DE ALUNOS TRANSPORTADOS';
        case 'atendimento':
            return '2. RELATÓRIO DE ATENDIMENTO POR ROTAS E ESCOLAS';
        case 'manutencoes':
            return props.sete
                ? '3. RELATÓRIO DE CUSTOS E MANUTENÇÃO DA FROTA ESCOLAR'
                : 'RELATÓRIO DE CUSTOS E MANUTENÇÃO DA FROTA ESCOLAR';
    }
});

const reportSubtitle = computed(() => {
    switch (props.activeTab) {
        case 'sete':
            return `Ano Letivo de Referência: ${props.sete?.ano_letivo ?? ''} • Total de Registros: ${props.sete?.registros.length ?? 0} estudante(s)`;
        case 'atendimento':
            return `Ano Letivo de Referência: ${props.atendimento?.ano_letivo ?? ''} • Consolidado de Rotas, Lotação e Unidades Escolares`;
        case 'manutencoes': {
            const de = props.manutencoes.filters.data_inicio ? formatDate(props.manutencoes.filters.data_inicio) : 'Início';
            const ate = props.manutencoes.filters.data_fim ? formatDate(props.manutencoes.filters.data_fim) : 'Atual';
            return `Período de Apuração: ${de} até ${ate} • ${props.manutencoes.kpis.total_ordens} Ordem(ns) de Serviço`;
        }
    }
});
</script>

<template>
    <div class="hidden print:block text-slate-900 bg-white font-sans">
        <!-- 1. Cabeçalho Institucional Oficial de Impressão -->
        <div class="border-b-2 border-slate-900 pb-3 mb-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img
                    src="/logo-gtem.png"
                    alt="GTEM"
                    class="h-12 w-12 object-contain"
                />
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-600">
                        Prefeitura Municipal de Pirapora • Estado de Minas Gerais
                    </div>
                    <div class="text-xs font-bold uppercase text-slate-800">
                        Secretaria Municipal de Educação (SEMED) — Diretoria de Transporte Escolar (GTEM)
                    </div>
                    <h1 class="text-sm font-black uppercase tracking-wide text-slate-950 mt-0.5">
                        {{ reportTitle }}
                    </h1>
                    <p class="text-[10px] text-slate-600">
                        {{ reportSubtitle }}
                    </p>
                </div>
            </div>

            <div class="text-right text-[10px] text-slate-600 space-y-0.5">
                <div><strong>Emitido em:</strong> {{ dataHoraEmissao }}</div>
                <div><strong>Emitido por:</strong> {{ operadorNome }}</div>
                <div><strong>Sistema:</strong> GTEM Pirapora/MG</div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- RELATÓRIO 1: SETE (EXPORTAÇÃO DE ALUNOS)                  -->
        <!-- ========================================================= -->
        <div v-if="activeTab === 'sete' && sete" class="space-y-4">
            <!-- Quadro Resumo SETE -->
            <table class="w-full border border-slate-400 text-[10px] mb-3">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 uppercase font-bold">
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Total de Alunos</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Localização Rural</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Localização Urbana</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Nível Fundamental</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Nível Médio / Outros</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="font-bold text-slate-900">
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ sete.kpis.total_alunos }} estudantes</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ sete.kpis.rural_count }} estudantes</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ sete.kpis.urbana_count }} estudantes</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ sete.kpis.fundamental_count }} estudantes</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ sete.kpis.medio_count }} Médio / {{ sete.kpis.outro_nivel_count }} Infantil e Outros</td>
                    </tr>
                </tbody>
            </table>

            <!-- Tabela Nominal de 10 Colunas do SETE (Sem truncamento) -->
            <table class="w-full border border-slate-400 text-[8.5pt]">
                <thead>
                    <tr class="bg-slate-200 text-slate-900 font-bold uppercase text-[7.5pt]">
                        <th class="border border-slate-400 px-1.5 py-1 text-center w-7">#</th>
                        <th class="border border-slate-400 px-2 py-1 text-left">Nome do Aluno</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-center">Data Nasc.</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-center">Sexo</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-center">Cor</th>
                        <th class="border border-slate-400 px-2 py-1 text-left">Nome Responsável</th>
                        <th class="border border-slate-400 px-2 py-1 text-left">Grau de Parentesco</th>
                        <th class="border border-slate-400 px-2 py-1 text-left">Endereço Aluno</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-center">Localização</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-center">Nível</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-center">Turno</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(r, index) in sete.registros"
                        :key="r.id"
                        class="odd:bg-white even:bg-slate-50"
                    >
                        <td class="border border-slate-300 px-1.5 py-1 text-center font-mono text-[7.5pt]">{{ index + 1 }}</td>
                        <td class="border border-slate-300 px-2 py-1 font-semibold">{{ r.nome_aluno }}</td>
                        <td class="border border-slate-300 px-1.5 py-1 text-center font-mono whitespace-nowrap">{{ r.data_nascimento }}</td>
                        <td class="border border-slate-300 px-1.5 py-1 text-center">{{ r.sexo }}</td>
                        <td class="border border-slate-300 px-1.5 py-1 text-center">{{ r.cor }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ r.nome_responsavel }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ r.grau_parentesco }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ r.endereco_aluno }}</td>
                        <td class="border border-slate-300 px-1.5 py-1 text-center font-semibold">{{ r.localizacao_aluno }}</td>
                        <td class="border border-slate-300 px-1.5 py-1 text-center">{{ r.nivel }}</td>
                        <td class="border border-slate-300 px-1.5 py-1 text-center">{{ r.turno }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ========================================================= -->
        <!-- RELATÓRIO 2: ATENDIMENTO POR ROTAS E ESCOLAS              -->
        <!-- ========================================================= -->
        <div v-else-if="activeTab === 'atendimento' && atendimento" class="space-y-4">
            <!-- Resumo Geral -->
            <table class="w-full border border-slate-400 text-[9pt]">
                <thead>
                    <tr class="bg-slate-200 text-slate-900 font-bold uppercase text-[8pt]">
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Total Transportados</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Zona Rural / Urbana</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Rede Municipal / Estadual</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Etapas (Fund. / Méd. / Inf.)</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Extensão Diária</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-right">Custo Per Capita</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="font-semibold">
                        <td class="border border-slate-400 px-2.5 py-1.5 font-bold">{{ atendimento.kpis.total_alunos }} alunos</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ atendimento.kpis.rural_count }} Rural ({{ atendimento.kpis.rural_percent }}%) • {{ atendimento.kpis.urbano_count }} Urbana</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ atendimento.kpis.municipal_count }} Municipal • {{ atendimento.kpis.estadual_count }} Estadual</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ atendimento.kpis.fundamental_count }} Fund. • {{ atendimento.kpis.medio_count }} Méd. • {{ atendimento.kpis.infantil_count }} Inf.</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ atendimento.kpis.total_km_diario }} KM/dia</td>
                        <td class="border border-slate-400 px-2.5 py-1.5 text-right font-bold">{{ formatCurrency(atendimento.kpis.custo_per_capita) }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Tabela 1: Quadro Demonstrativo por Linha / Rota -->
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-1.5">
                    2.1. Quadro Demonstrativo de Ocupação por Linha / Rota Municipal
                </h2>
                <table class="w-full border border-slate-400 text-[8.5pt]">
                    <thead>
                        <tr class="bg-slate-200 text-slate-900 font-bold uppercase text-[7.5pt]">
                            <th class="border border-slate-400 px-2 py-1 text-left">Código & Linha</th>
                            <th class="border border-slate-400 px-2 py-1 text-center">Tipo</th>
                            <th class="border border-slate-400 px-2 py-1 text-center">Veículo (Placa)</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Extensão (KM)</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Alunos Ativos</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Capacidade</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Taxa de Ocupação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in atendimento.linhas" :key="l.id" class="odd:bg-white even:bg-slate-50">
                            <td class="border border-slate-300 px-2 py-1 font-semibold">{{ l.codigo }} — {{ l.nome }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-center">{{ l.tipo }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-center font-mono">{{ l.veiculo_placa }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-right">{{ l.km_estimada }} KM</td>
                            <td class="border border-slate-300 px-2 py-1 text-right font-bold">{{ l.total_alunos }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-right">{{ l.capacidade }} lug.</td>
                            <td class="border border-slate-300 px-2 py-1 text-right font-bold">{{ l.taxa_ocupacao }}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tabela 2: Atendimento por Escola -->
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-1.5">
                    2.2. Demonstrativo de Estudantes Atendidos por Unidade Escolar
                </h2>
                <table class="w-full border border-slate-400 text-[8.5pt]">
                    <thead>
                        <tr class="bg-slate-200 text-slate-900 font-bold uppercase text-[7.5pt]">
                            <th class="border border-slate-400 px-2 py-1 text-left">Unidade Escolar</th>
                            <th class="border border-slate-400 px-2 py-1 text-center">Rede de Ensino</th>
                            <th class="border border-slate-400 px-2 py-1 text-center">Polo / Região</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Alunos Transportados</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="e in atendimento.escolas" :key="e.id" class="odd:bg-white even:bg-slate-50">
                            <td class="border border-slate-300 px-2 py-1 font-semibold">{{ e.nome }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-center">{{ e.rede }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-center">{{ e.polo_regiao }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-right font-bold">{{ e.total_alunos }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- RELATÓRIO 3: CUSTOS E MANUTENÇÃO DA FROTA                 -->
        <!-- ========================================================= -->
        <div v-else-if="activeTab === 'manutencoes'" class="space-y-4">
            <!-- Resumo Financeiro -->
            <table class="w-full border border-slate-400 text-[9pt]">
                <thead>
                    <tr class="bg-slate-200 text-slate-900 font-bold uppercase text-[8pt]">
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Total Geral Investido</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Despesas com Peças</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Serviços Mecânicos (Mão de Obra)</th>
                        <th class="border border-slate-400 px-2.5 py-1.5 text-left">Total de Ordens de Serviço</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="font-bold">
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ formatCurrency(manutencoes.kpis.total_investido) }}</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ formatCurrency(manutencoes.kpis.total_pecas) }}</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ formatCurrency(manutencoes.kpis.total_servicos) }}</td>
                        <td class="border border-slate-400 px-2.5 py-1.5">{{ manutencoes.kpis.total_ordens }} O.S. ({{ manutencoes.kpis.total_preventivas }} Preventivas / {{ manutencoes.kpis.total_corretivas }} Corretivas)</td>
                    </tr>
                </tbody>
            </table>

            <!-- Tabela 1: Custos consolidados por Veículo -->
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-1.5">
                    3.1. Consolidado de Custos de Manutenção por Veículo da Frota
                </h2>
                <table class="w-full border border-slate-400 text-[8.5pt]">
                    <thead>
                        <tr class="bg-slate-200 text-slate-900 font-bold uppercase text-[7.5pt]">
                            <th class="border border-slate-400 px-2 py-1 text-left">Patrimônio E-Contas</th>
                            <th class="border border-slate-400 px-2 py-1 text-left">Placa & Modelo</th>
                            <th class="border border-slate-400 px-2 py-1 text-center">Qtd. O.S. (Prev. / Corr.)</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Peças (R$)</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Serviços (R$)</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Valor Total (R$)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="v in manutencoes.por_veiculo" :key="v.veiculo_id" class="odd:bg-white even:bg-slate-50">
                            <td class="border border-slate-300 px-2 py-1 font-mono font-semibold">{{ v.e_contas }}</td>
                            <td class="border border-slate-300 px-2 py-1 font-semibold">{{ v.placa }} — {{ v.modelo }} ({{ v.ano }})</td>
                            <td class="border border-slate-300 px-2 py-1 text-center">{{ v.total_ordens }} ({{ v.total_preventivas }}P / {{ v.total_corretivas }}C)</td>
                            <td class="border border-slate-300 px-2 py-1 text-right">{{ formatCurrency(v.valor_pecas) }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-right">{{ formatCurrency(v.valor_servicos) }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-right font-bold">{{ formatCurrency(v.valor_total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tabela 2: Relação Analítica de Ordens de Serviço -->
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-1.5">
                    3.2. Relação Analítica de Ordens de Serviço Executadas
                </h2>
                <table class="w-full border border-slate-400 text-[8pt]">
                    <thead>
                        <tr class="bg-slate-200 text-slate-900 font-bold uppercase text-[7.5pt]">
                            <th class="border border-slate-400 px-2 py-1 text-left">Nº O.S.</th>
                            <th class="border border-slate-400 px-2 py-1 text-center">Data</th>
                            <th class="border border-slate-400 px-2 py-1 text-center">Placa</th>
                            <th class="border border-slate-400 px-2 py-1 text-left">Oficina / Fornecedor</th>
                            <th class="border border-slate-400 px-2 py-1 text-left">Serviço Executado</th>
                            <th class="border border-slate-400 px-2 py-1 text-center">Tipo</th>
                            <th class="border border-slate-400 px-2 py-1 text-right">Valor Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="o in manutencoes.ordens_recentes" :key="o.id" class="odd:bg-white even:bg-slate-50">
                            <td class="border border-slate-300 px-2 py-1 font-mono font-semibold whitespace-nowrap">{{ o.numero_ordem }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-center font-mono whitespace-nowrap">{{ formatDate(o.data_servico) }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-center font-mono font-semibold">{{ o.placa }}</td>
                            <td class="border border-slate-300 px-2 py-1">{{ o.fornecedor }}</td>
                            <td class="border border-slate-300 px-2 py-1">{{ o.servico }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-center">{{ o.tipo }}</td>
                            <td class="border border-slate-300 px-2 py-1 text-right font-bold whitespace-nowrap">{{ formatCurrency(o.valor_total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rodapé Institucional e Bloco de Assinatura -->
        <div class="mt-8 pt-4 border-t border-slate-300 flex items-end justify-between text-[9pt] text-slate-600">
            <div>
                <div>Documento gerado eletronicamente pelo sistema <strong>GTEM — Gestão do Transporte Escolar Municipal</strong>.</div>
                <div>Secretaria Municipal de Educação de Pirapora/MG • {{ dataHoraEmissao }}</div>
            </div>

            <div class="text-center w-64">
                <div class="border-t border-slate-800 pt-1 font-bold text-slate-900">
                    {{ operadorNome }}
                </div>
                <div class="text-[8pt] text-slate-500">
                    Coordenação do Transporte Escolar — SEMED Pirapora/MG
                </div>
            </div>
        </div>
    </div>
</template>
