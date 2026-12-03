<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type {
    BairroItem,
    EscolaItem,
    LinhaItem,
    RematriculaChildItem,
    RematriculaGuardianData,
} from '@/types/rematricula';
import {
    AlertCircle,
    ArrowLeft,
    Building2,
    Bus,
    Calendar,
    Check,
    CheckCircle2,
    GraduationCap,
    HeartHandshake,
    Info,
    MapPin,
    Phone,
    Route,
    Send,
    ShieldCheck,
    User,
    Users,
} from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';
import RematriculaExistingRequestsCard from './RematriculaExistingRequestsCard.vue';

const props = defineProps<{
    guardian: RematriculaGuardianData;
    linhas: LinhaItem[];
    escolas: EscolaItem[];
    bairros: BairroItem[];
    loading: boolean;
}>();

const emit = defineEmits<{
    (e: 'back'): void;
    (e: 'submit', payload: any): void;
    (e: 'track-protocol', protocolo: string): void;
}>();

// Estado do formulário
const formGuardian = reactive({
    telefone_principal: props.guardian.telefone_principal,
    endereco_residencial: props.guardian.endereco_residencial,
    bairro_comunidade: props.guardian.bairro_comunidade || '',
    observacoes: '',
});

const formFilhos = reactive<RematriculaChildItem[]>(
    props.guardian.filhos.map((f) => ({
        ...f,
        linha_id: f.linha_id || null,
        serie: f.serie || '',
    }))
);

// Mapeamento de escolas para busca rápida
const escolaMap = computed(() => {
    const map = new Map<number, EscolaItem>();
    props.escolas.forEach((e) => map.set(e.id, e));
    return map;
});

// Opções de escolas formatadas
const escolaOptions = computed(() =>
    props.escolas.map((e) => ({
        label: `${e.nome} (${e.rede})`,
        value: String(e.id),
    }))
);

// Opções de bairros oficiais
const bairroOptions = computed(() =>
    props.bairros.map((b) => ({
        label: `${b.nome} (${b.zona})`,
        value: b.nome,
    }))
);

// Obtém turnos disponíveis para a escola de um filho
const getTurnosForEscola = (escolaId: number) => {
    const escola = escolaMap.value.get(escolaId);
    if (!escola || !escola.turnos_disponiveis || escola.turnos_disponiveis.length === 0) {
        return [
            { label: 'Manhã', value: 'MANHA' },
            { label: 'Tarde', value: 'TARDE' },
            { label: 'Integral', value: 'INTEGRAL' },
        ];
    }
    const labelMap: Record<string, string> = {
        MANHA: 'Manhã',
        TARDE: 'Tarde',
        INTEGRAL: 'Integral',
    };
    return escola.turnos_disponiveis.map((t) => ({
        label: labelMap[t] || t,
        value: t,
    }));
};

// Obtém séries disponíveis para a escola de um filho
const getSeriesForEscola = (escolaId: number) => {
    const escola = escolaMap.value.get(escolaId);
    if (!escola || !escola.series_disponiveis || escola.series_disponiveis.length === 0) {
        return [];
    }
    return escola.series_disponiveis.map((s) => ({
        label: s,
        value: s,
    }));
};

/**
 * Motor Reativo de Cruzamento de Rota por Zoneamento:
 * Cruza Bairro da Família + Escola Pretendida + Turno Escolar.
 */
const getMatchingLines = (escolaId: number, turno: string) => {
    const currentBairro = formGuardian.bairro_comunidade?.trim().toUpperCase();
    if (!currentBairro) return [];

    return props.linhas.filter((linha) => {
        // 1. Verifica Bairro
        const atendeBairro = linha.bairros?.some((b) => {
            const matchesNome = b.nome.toUpperCase() === currentBairro;
            if (!matchesNome) return false;
            const turnoVinculo = b.pivot?.turno;
            if (turnoVinculo && turnoVinculo !== 'AMBOS' && turnoVinculo !== turno) {
                return false;
            }
            return true;
        }) ?? (
            linha.nome.toUpperCase().includes(currentBairro)
        );

        if (!atendeBairro) return false;

        // 2. Verifica Turno da Linha
        if (linha.turno && linha.turno !== 'AMBOS' && linha.turno !== turno) {
            return false;
        }

        // 3. Verifica Escola
        if (linha.escolas && linha.escolas.length > 0) {
            const atendeEscola = linha.escolas.some((e) => e.id === escolaId);
            if (!atendeEscola) return false;
        }

        return true;
    });
};

// Observa mudanças de bairro, escola e turno para atualizar a pré-alocação de cada filho
watch(
    [() => formGuardian.bairro_comunidade, () => formFilhos],
    () => {
        formFilhos.forEach((filho) => {
            if (!filho.selecionado) return;
            const matching = getMatchingLines(filho.escola_id, filho.turno);

            if (matching.length === 1) {
                filho.linha_id = matching[0].id;
            } else if (matching.length > 1) {
                const stillValid = matching.some((m) => m.id === filho.linha_id);
                if (!stillValid) {
                    filho.linha_id = matching[0].id;
                }
            } else {
                filho.linha_id = null;
            }
        });
    },
    { deep: true, immediate: true }
);

const onEscolaChange = (filho: RematriculaChildItem, novaEscolaId: number) => {
    filho.escola_id = novaEscolaId;
    const turnos = getTurnosForEscola(novaEscolaId);
    if (!turnos.some((t) => t.value === filho.turno)) {
        filho.turno = (turnos[0]?.value as any) || 'MANHA';
    }
    const series = getSeriesForEscola(novaEscolaId);
    if (series.length > 0 && !series.some((s) => s.value === filho.serie)) {
        filho.serie = series[0]?.value || '';
    }
};

const totalSelecionados = computed(() => formFilhos.filter((f) => f.selecionado).length);

const handleSubmit = () => {
    emit('submit', {
        responsavel_id: props.guardian.id,
        telefone_principal: formGuardian.telefone_principal,
        endereco_residencial: formGuardian.endereco_residencial,
        bairro_comunidade: formGuardian.bairro_comunidade,
        observacoes: formGuardian.observacoes,
        filhos: formFilhos,
    });
};

const getInitials = (name: string) => {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((n) => n[0].toUpperCase())
        .join('');
};

const maskedGuardianCpf = computed(() => {
    const raw = props.guardian.cpf;
    if (!raw) return 'Cadastrado no processo físico';
    if (raw.includes('*')) return raw;
    const digits = raw.replace(/\D/g, '');
    if (digits.length === 11) {
        return `${digits.slice(0, 3)}.***.***-${digits.slice(-2)}`;
    }
    return raw;
});
</script>

<template>
    <div class="space-y-6 w-full max-w-full overflow-hidden">
        <!-- Barra de Identificação do Responsável Legal (Full-Width) -->
        <div class="rounded-xl border border-slate-200/90 bg-white p-4 sm:p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900 flex flex-col sm:flex-row sm:items-center justify-between gap-4 w-full max-w-full">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#0F2942] text-white dark:bg-slate-800 dark:text-emerald-400 font-bold">
                    <User class="h-5 w-5" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Responsável Legal Cadastrado</span>
                        <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Zona {{ guardian.zona }}
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white leading-tight">
                        {{ guardian.nome }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        CPF: {{ maskedGuardianCpf }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <div class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                    <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                    <span>{{ formFilhos.length }} {{ formFilhos.length === 1 ? 'dependente localizado' : 'irmãos localizados' }}</span>
                </div>
            </div>
        </div>

        <!-- Histórico de Solicitações já enviadas pela Família -->
        <RematriculaExistingRequestsCard
            v-if="guardian.solicitacoes_recentes && guardian.solicitacoes_recentes.length > 0"
            :requests="guardian.solicitacoes_recentes"
            @track="emit('track-protocol', $event)"
        />

        <!-- Grade de Conteúdo: Coluna Lateral de Domicílio + Coluna Central dos Estudantes -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Coluna Lateral (4 cols): Domicílio, Contato e Observações -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Painel Domiciliar -->
                <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-4">
                    <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center gap-2">
                            <MapPin class="h-4 w-4 text-emerald-600" />
                            Domicílio da Família
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                            O endereço abaixo é válido para todos os irmãos e serve para calcular a rota escolar.
                        </p>
                    </div>

                    <div class="space-y-3.5">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Telefone / WhatsApp para Contato *
                            </label>
                            <BaseInput
                                v-model="formGuardian.telefone_principal"
                                placeholder="(38) 99999-0000"
                                inputmode="tel"
                                required
                            />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Bairro ou Comunidade Rural *
                            </label>
                            <input
                                v-model="formGuardian.bairro_comunidade"
                                list="bairros-list"
                                placeholder="Selecione ou digite..."
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs transition focus:border-[#0F2942] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#0F2942] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                required
                            />
                            <datalist id="bairros-list">
                                <option
                                    v-for="b in bairros"
                                    :key="b.id"
                                    :value="b.nome"
                                >
                                    {{ b.nome }} ({{ b.zona }})
                                </option>
                            </datalist>
                            <span class="text-[10px] text-slate-400 block">
                                Base do zoneamento do transporte municipal
                            </span>
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Endereço Residencial Atual *
                            </label>
                            <BaseInput
                                v-model="formGuardian.endereco_residencial"
                                placeholder="Rua, número, fazenda ou referência"
                                required
                            />
                        </div>
                    </div>
                </div>

                <!-- Observações para a SEMED -->
                <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        Observações para a SEMED (Opcional)
                    </label>
                    <textarea
                        v-model="formGuardian.observacoes"
                        rows="3"
                        placeholder="Ex: Mudança de ponto de embarque, necessidades especiais, orientações médicas..."
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-900 transition focus:border-[#0F2942] focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                    />
                </div>

                <!-- Box Informativo de Irmãos -->
                <div v-if="formFilhos.length > 1" class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 text-xs text-emerald-900 dark:border-emerald-900/40 dark:bg-emerald-950/20 dark:text-emerald-200 space-y-1">
                    <strong class="font-bold block flex items-center gap-1.5">
                        <HeartHandshake class="h-4 w-4 text-emerald-600" />
                        Garantia de Transporte para Irmãos
                    </strong>
                    <p class="leading-relaxed text-[11px]">
                        O sistema prioriza a alocação de irmãos matriculados no mesmo turno no mesmo veículo escolar para comodidade da família.
                    </p>
                </div>
            </div>

            <!-- Coluna Principal (8 cols): Lista de Estudantes e Configuração Escolar -->
            <div class="lg:col-span-8 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200/80 pb-3 dark:border-slate-800">
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Estudantes Vinculados à Família
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Marque os dependentes que renovarão o transporte escolar para o ano letivo de 2026.
                        </p>
                    </div>

                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">
                        {{ totalSelecionados }} de {{ formFilhos.length }} selecionados
                    </span>
                </div>

                <!-- Cards dos Estudantes -->
                <div
                    v-for="filho in formFilhos"
                    :key="filho.aluno_id"
                    class="rounded-xl border p-4 sm:p-5 transition-all shadow-2xs dark:bg-slate-900"
                    :class="[
                        filho.selecionado
                            ? 'border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900 ring-1 ring-slate-200 dark:ring-slate-800'
                            : 'border-slate-200 bg-slate-50/60 opacity-60 dark:border-slate-800 dark:bg-slate-950',
                    ]"
                >
                    <!-- Linha do Cabeçalho do Filho: Checkbox Ampla e Nome -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <label class="flex items-center gap-3 cursor-pointer select-none flex-1">
                            <input
                                v-model="filho.selecionado"
                                type="checkbox"
                                class="h-6 w-6 rounded border-slate-300 text-[#0F2942] focus:ring-[#0F2942] cursor-pointer shrink-0"
                            />
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 font-bold text-xs text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ getInitials(filho.nome) }}
                                </div>
                                <div>
                                    <h5 class="text-sm font-bold text-slate-900 dark:text-white leading-tight">
                                        {{ filho.nome }}
                                    </h5>
                                    <span class="text-[11px] text-slate-400">
                                        Nascimento: {{ filho.data_nascimento }}
                                    </span>
                                </div>
                            </div>
                        </label>

                        <div class="self-start sm:self-auto pl-9 sm:pl-0">
                            <BaseBadge :variant="filho.selecionado ? 'success' : 'neutral'" size="sm">
                                {{ filho.selecionado ? '✓ Rematrícula Ativa' : 'Não Selecionado' }}
                            </BaseBadge>
                        </div>
                    </div>

                    <!-- Campos Escolares e Linha (apenas se selecionado) -->
                    <div v-if="filho.selecionado" class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 space-y-4 animate-fade-in">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="space-y-1">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    Escola de Matrícula *
                                </label>
                                <BaseSelect
                                    :model-value="String(filho.escola_id)"
                                    :options="escolaOptions"
                                    @update:model-value="onEscolaChange(filho, Number($event))"
                                />
                            </div>

                            <div class="space-y-1">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    Turno Escolar *
                                </label>
                                <BaseSelect
                                    v-model="filho.turno"
                                    :options="getTurnosForEscola(filho.escola_id)"
                                />
                            </div>

                            <div class="space-y-1">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    Série / Ano Escolar *
                                </label>
                                <template v-if="getSeriesForEscola(filho.escola_id).length > 0">
                                    <BaseSelect
                                        v-model="filho.serie"
                                        :options="getSeriesForEscola(filho.escola_id)"
                                    />
                                </template>
                                <template v-else>
                                    <BaseInput
                                        v-model="filho.serie"
                                        placeholder="Ex: 8º Ano, 1º Ano Médio..."
                                    />
                                </template>
                            </div>
                        </div>

                        <!-- Card de Rota e Zoneamento -->
                        <div
                            class="rounded-lg border p-3.5 text-xs transition"
                            :class="[
                                getMatchingLines(filho.escola_id, filho.turno).length > 0
                                    ? 'border-emerald-200 bg-emerald-50/50 dark:border-emerald-900/40 dark:bg-emerald-950/20'
                                    : 'border-amber-200 bg-amber-50/50 dark:border-amber-900/40 dark:bg-amber-950/20'
                            ]"
                        >
                            <!-- Caso 1: 1 Linha Direta -->
                            <div v-if="getMatchingLines(filho.escola_id, filho.turno).length === 1" class="flex items-start gap-2.5">
                                <Bus class="h-4 w-4 text-emerald-600 mt-0.5 shrink-0" />
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <strong class="font-bold text-slate-900 dark:text-white">
                                            Linha Designada: {{ getMatchingLines(filho.escola_id, filho.turno)[0].nome }}
                                        </strong>
                                        <BaseBadge variant="success" size="sm">Automática</BaseBadge>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Atende o bairro <strong>{{ formGuardian.bairro_comunidade }}</strong> e a escola selecionada no turno <strong>{{ filho.turno }}</strong>.
                                    </p>
                                </div>
                            </div>

                            <!-- Caso 2: Múltiplas Linhas -->
                            <div v-else-if="getMatchingLines(filho.escola_id, filho.turno).length > 1" class="space-y-2">
                                <div class="flex items-center gap-2 font-bold text-slate-800 dark:text-slate-200">
                                    <Route class="h-4 w-4 text-blue-600" />
                                    <span>Selecione a Linha de Preferência:</span>
                                </div>
                                <BaseSelect
                                    :model-value="String(filho.linha_id || '')"
                                    :options="getMatchingLines(filho.escola_id, filho.turno).map((l) => ({
                                        label: `${l.nome} (${l.tipo_itinerario})`,
                                        value: String(l.id),
                                    }))"
                                    @update:model-value="filho.linha_id = Number($event)"
                                />
                            </div>

                            <!-- Caso 3: Rota sob Homologação Especial -->
                            <div v-else class="flex items-start gap-2 text-slate-600 dark:text-slate-300">
                                <AlertCircle class="h-4 w-4 text-amber-600 mt-0.5 shrink-0" />
                                <div>
                                    <strong class="font-bold text-amber-900 dark:text-amber-300">Análise de Zoneamento Técnico</strong>
                                    <p class="text-[11px] mt-0.5">
                                        Não há rota automática direta para este bairro e turno. Os fiscais da SEMED definirão a linha durante a homologação.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barra de Ações Responsiva (Sem margens negativas que causem rolagem lateral) -->
                <div class="w-full max-w-full border-t border-slate-200/80 pt-4 dark:border-slate-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="sm:hidden flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                        <span>Total Selecionado:</span>
                        <strong class="font-bold text-slate-900 dark:text-white">
                            {{ totalSelecionados }} de {{ formFilhos.length }} {{ formFilhos.length === 1 ? 'filho' : 'irmãos' }}
                        </strong>
                    </div>

                    <div class="flex items-center gap-2 w-full justify-between">
                        <BaseButton
                            variant="outline"
                            type="button"
                            class="min-h-[44px] px-3 sm:px-4 text-xs sm:text-sm shrink-0 cursor-pointer"
                            @click="$emit('back')"
                        >
                            <ArrowLeft class="mr-1.5 h-4 w-4" />
                            Voltar
                        </BaseButton>

                        <BaseButton
                            variant="primary"
                            type="button"
                            class="flex-1 sm:flex-none px-4 sm:px-6 py-2.5 min-h-[44px] font-bold shadow-xs text-xs sm:text-sm cursor-pointer"
                            :loading="loading"
                            :disabled="totalSelecionados === 0"
                            @click="handleSubmit"
                        >
                            <Send class="mr-1.5 h-4 w-4" />
                            <span>Confirmar ({{ totalSelecionados }})</span>
                        </BaseButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
