<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { Student } from '@/types/student';
import { router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bus,
    Calendar,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    Download,
    ExternalLink,
    FileCheck2,
    FileText,
    GraduationCap,
    HeartHandshake,
    KeyRound,
    MapPin,
    Phone,
    Printer,
    RefreshCw,
    UploadCloud,
    Users,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    studentId: number | null;
}>();

defineEmits<{
    (e: 'close'): void;
    (e: 'manage-term', student: Student): void;
}>();

const { formatDate, formatCpf, formatPhone } = useFormatters();
const page = usePage<any>();
const isOperadorRota = computed(() => ['motorista', 'monitor'].includes(page.props.auth?.user?.role || ''));

const loading = ref(false);
const details = ref<any>(null);
const copied = ref(false);
const regeneratingCode = ref(false);

const copyCode = async (code: string) => {
    try {
        await navigator.clipboard.writeText(code);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch (err) {
        console.error('Falha ao copiar:', err);
    }
};

const regerarCodigo = (responsavelId?: number) => {
    if (!responsavelId) return;
    if (!confirm('Deseja realmente regerar o código de acesso deste responsável? O código anterior deixará de funcionar imediatamente.')) {
        return;
    }
    regeneratingCode.value = true;
    router.post(
        route('admin.rematriculas.regerar-codigo', responsavelId),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                fetchDetails();
            },
            onFinish: () => {
                regeneratingCode.value = false;
            },
        }
    );
};

const fetchDetails = async () => {
    if (!props.studentId) return;
    loading.value = true;
    try {
        const res = await fetch(route('alunos.show', props.studentId));
        if (res.ok) {
            details.value = await res.json();
        }
    } catch (e) {
        console.error('Erro ao buscar detalhes do estudante:', e);
    } finally {
        loading.value = false;
    }
};

watch(
    () => props.studentId,
    (newId) => {
        if (newId && props.show) {
            fetchDetails();
        } else {
            details.value = null;
        }
    },
    { immediate: true }
);

watch(
    () => props.show,
    (open) => {
        if (open && props.studentId) {
            fetchDetails();
        }
    }
);

const downloadTermo = () => {
    if (props.studentId) {
        window.open(route('alunos.termo-pdf', { aluno: props.studentId, inline: 1 }), '_blank');
    }
};

const downloadTermoPdf = () => {
    if (props.studentId) {
        window.open(route('alunos.termo-pdf', props.studentId), '_blank');
    }
};

const viewSignedTerm = (matriculaId?: number) => {
    if (props.studentId) {
        window.open(route('alunos.termo-assinado.show', { aluno: props.studentId, matricula_id: matriculaId }), '_blank');
    }
};
</script>

<template>
    <BaseModal
        :show="show"
        :title="details ? `Prontuário do Aluno: ${details.aluno.nome}` : 'Prontuário do Aluno'"
        max-width="2xl"
        @close="$emit('close')"
    >
        <div v-if="loading" class="flex flex-col items-center justify-center py-12">
            <div class="h-8 w-8 animate-spin rounded-full border-4 border-indigo-600 border-t-transparent" />
            <p class="mt-3 text-sm text-slate-500">Carregando prontuário escolar...</p>
        </div>

        <div v-else-if="details" class="space-y-6">
            <!-- Header Resumo -->
            <div class="flex flex-col gap-4 rounded-md border border-slate-200/80 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-850">
                <div class="flex items-center gap-3">
                    <span class="inline-flex rounded-md bg-indigo-100 p-3 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400">
                        <GraduationCap class="h-6 w-6" />
                    </span>
                    <div>
                        <h4 class="text-base font-bold text-slate-900 dark:text-white">
                            {{ details.aluno.nome }}
                        </h4>
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            Nasc.: {{ formatDate(details.aluno.data_nascimento) }}
                            <span v-if="details.aluno.matricula_escolar"> • Matrícula Censo: {{ details.aluno.matricula_escolar }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <BaseBadge :variant="details.aluno.status === 'ATIVO' ? 'success' : 'warning'">
                        {{ details.aluno.status }}
                    </BaseBadge>
                    <span v-if="details.aluno.necessidades_especiais" class="inline-flex items-center rounded-sm bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-400">
                        <HeartHandshake class="mr-1 h-3.5 w-3.5" /> PCD
                    </span>
                </div>
            </div>

            <!-- Rota & Frequência (RN-03) -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Card Rota -->
                <div class="rounded-md border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Linha de Transporte</span>
                        <Bus class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                    </div>
                    <div class="mt-2 font-bold text-slate-900 dark:text-white">
                        {{ details.aluno.matricula_ativa?.linha?.nome || 'Sem Rota Vinculada' }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Veículo: {{ details.aluno.matricula_ativa?.linha?.veiculo?.modelo }} (Placa: {{ details.aluno.matricula_ativa?.linha?.veiculo?.placa }})
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Motorista: {{ details.aluno.matricula_ativa?.linha?.motorista_titular?.nome || 'Escalado pela SEMED' }}
                    </p>
                </div>

                <!-- Card Frequência e Alerta RN-03 -->
                <div
                    class="rounded-md border p-4"
                    :class="[
                        details.risco_evasao_15_faltas
                            ? 'border-rose-300 bg-rose-50/50 dark:border-rose-900/40 dark:bg-rose-950/20'
                            : 'border-emerald-300 bg-emerald-50/50 dark:border-emerald-900/40 dark:bg-emerald-950/20',
                    ]"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="details.risco_evasao_15_faltas ? 'text-rose-700 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400'">
                            Frequência Escolar (RN-03)
                        </span>
                        <component
                            :is="details.risco_evasao_15_faltas ? AlertTriangle : CheckCircle2"
                            class="h-4 w-4"
                            :class="details.risco_evasao_15_faltas ? 'text-rose-600' : 'text-emerald-600'"
                        />
                    </div>
                    <div class="mt-2 text-lg font-bold font-mono" :class="details.risco_evasao_15_faltas ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'">
                        {{ details.faltas_consecutivas }} faltas consecutivas
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ details.faltas_consecutivas >= 15 ? 'VAGA SUJEITA A CANCELAMENTO POR EVASÃO (RN-03)' : (details.faltas_consecutivas >= 10 ? 'Atenção: aproximando-se do limite de 15 faltas' : 'Frequência regular') }}
                    </p>
                </div>
            </div>

            <!-- Histórico Escolar & Transporte por Ano Letivo -->
            <div class="rounded-md border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Calendar class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                        <h5 class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            Histórico de Matrículas por Ano Letivo
                        </h5>
                    </div>
                    <span class="text-xs text-slate-400">
                        {{ details.aluno.matriculas_transporte?.length || 0 }} ano(s) registrado(s)
                    </span>
                </div>

                <div v-if="details.aluno.matriculas_transporte && details.aluno.matriculas_transporte.length > 0" class="space-y-2">
                    <div
                        v-for="mat in details.aluno.matriculas_transporte"
                        :key="mat.id"
                        class="flex flex-col gap-2 rounded border border-slate-100 bg-slate-50 p-3 text-xs sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-800/50"
                    >
                        <div class="flex items-center gap-2.5">
                            <span class="rounded-md bg-indigo-100 px-2 py-1 font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                {{ mat.ano_letivo }}
                            </span>
                            <div>
                                <div class="font-bold text-slate-800 dark:text-slate-200">
                                    {{ mat.escola?.nome || 'Escola não informada' }}
                                    <span v-if="mat.serie" class="font-normal text-slate-500"> • {{ mat.serie }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Rota: {{ mat.linha?.nome || 'Linha não vinculada' }} ({{ mat.turno }})
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span v-if="mat.identificador_matricula" class="rounded bg-sky-100 px-2 py-0.5 font-mono text-[11px] font-bold text-sky-800 dark:bg-sky-950/80 dark:text-sky-300">
                                Matrícula: {{ mat.identificador_matricula }}
                            </span>
                            <span v-if="mat.numero_termo_anual" class="font-mono text-[11px] text-slate-500">
                                Termo: {{ mat.numero_termo_anual }}
                            </span>
                            <button
                                v-if="mat.termo_assinado_path"
                                type="button"
                                class="inline-flex items-center gap-1 rounded bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-800 hover:bg-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300"
                                @click="viewSignedTerm(mat.id)"
                            >
                                <FileCheck2 class="h-3 w-3" />
                                Ver Termo Assinado
                                <ExternalLink class="h-2.5 w-2.5" />
                            </button>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                            >
                                <Clock class="h-3 w-3" />
                                Assinatura Pendente
                            </span>
                            <BaseBadge :variant="mat.status_vaga === 'ATIVA' ? 'success' : (mat.status_vaga === 'ENCERRADA' ? 'neutral' : 'danger')">
                                {{ mat.status_vaga }}
                            </BaseBadge>
                        </div>
                    </div>
                </div>

                <div v-else class="text-xs text-slate-400 italic">
                    Nenhum registro de matrícula anterior localizado.
                </div>
            </div>

            <!-- RN-09: Agrupamento Familiar de Irmãos -->
            <div class="rounded-md border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Users class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                        <h5 class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            Irmãos Cadastrados (Regra Familiar RN-09)
                        </h5>
                    </div>
                    <span class="text-xs text-slate-400">
                        Responsável: {{ details.aluno.responsavel?.nome }}
                    </span>
                </div>

                <div v-if="details.irmaos && details.irmaos.length > 0" class="space-y-2">
                    <div
                        v-for="irmao in details.irmaos"
                        :key="irmao.id"
                        class="flex items-center justify-between rounded border border-slate-100 bg-slate-50 px-3 py-2 text-xs dark:border-slate-800 dark:bg-slate-800/50"
                    >
                        <div>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ irmao.nome }}</span>
                            <span class="ml-2 text-slate-400">({{ formatDate(irmao.data_nascimento) }})</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-slate-600 dark:text-slate-300">
                                {{ irmao.matricula_ativa?.linha?.nome || 'Sem Rota' }}
                            </span>
                            <BaseBadge :variant="irmao.matricula_ativa?.linha_id === details.aluno.matricula_ativa?.linha_id ? 'success' : 'warning'">
                                {{ irmao.matricula_ativa?.linha_id === details.aluno.matricula_ativa?.linha_id ? 'Mesma Rota' : 'Rota Diferente' }}
                            </BaseBadge>
                        </div>
                    </div>
                </div>

                <div v-else class="text-xs text-slate-400 italic">
                    Nenhum outro irmão vinculado a este mesmo responsável no sistema.
                </div>
            </div>

            <!-- Dados do Responsável Legal & Acesso à Rematrícula -->
            <div class="rounded-md border border-slate-200/80 bg-slate-50/60 p-4 text-xs dark:border-slate-800 dark:bg-slate-850">
                <div class="flex items-center gap-2 font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    <Phone class="h-4 w-4 text-indigo-500" />
                    Contato e Dados do Responsável
                </div>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 text-slate-600 dark:text-slate-400">
                    <div><strong>Nome:</strong> {{ details.aluno.responsavel?.nome }}</div>
                    <div><strong>CPF:</strong> {{ formatCpf(details.aluno.responsavel?.cpf) }}</div>
                    <div><strong>Data Nasc.:</strong> {{ formatDate(details.aluno.responsavel?.data_nascimento) }}</div>
                    <div><strong>Telefone:</strong> {{ formatPhone(details.aluno.responsavel?.telefone_principal) }}</div>
                    <div><strong>Endereço:</strong> {{ details.aluno.endereco || details.aluno.responsavel?.endereco_residencial }}</div>
                    <div><strong>Cidade / Bairro:</strong> {{ details.aluno.cidade || 'Pirapora' }} - {{ details.aluno.bairro || details.aluno.responsavel?.bairro_comunidade }} ({{ details.aluno.responsavel?.zona || 'RURAL' }})</div>
                </div>

                <!-- Credencial de Acesso Familiar à Rematrícula -->
                <div v-if="!isOperadorRota" class="mt-3.5 flex flex-col gap-2 rounded-md border border-indigo-200 bg-indigo-50/80 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-indigo-900/60 dark:bg-indigo-950/40">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-md bg-indigo-600 text-white shadow-xs">
                            <KeyRound class="h-4 w-4" />
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-indigo-900 dark:text-indigo-300">
                                Código Familiar (GTEM)
                            </div>
                            <div class="font-mono text-base font-extrabold text-indigo-700 dark:text-indigo-300">
                                {{ details.aluno.responsavel?.codigo_acesso || 'NÃO GERADO' }}
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            v-if="details.aluno.responsavel?.codigo_acesso"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 shadow-xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-750"
                            @click="copyCode(details.aluno.responsavel.codigo_acesso)"
                        >
                            <component :is="copied ? Check : Copy" class="h-3.5 w-3.5 text-slate-500" :class="{ 'text-emerald-600': copied }" />
                            <span>{{ copied ? 'Copiado!' : 'Copiar' }}</span>
                        </button>
                        <button
                            type="button"
                            :disabled="regeneratingCode"
                            class="inline-flex items-center gap-1.5 rounded-md border border-indigo-300 bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700 disabled:opacity-60"
                            @click="regerarCodigo(details.aluno.responsavel?.id)"
                        >
                            <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': regeneratingCode }" />
                            <span>Regerar</span>
                        </button>
                    </div>
                </div>
                <div v-else class="mt-3.5 flex items-center justify-between rounded-md border border-slate-200 bg-slate-100/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-800/40">
                    <span class="font-semibold text-slate-600 dark:text-slate-300">Código de Acesso do Responsável:</span>
                    <span class="font-mono font-bold tracking-widest text-slate-400">****** (Protegido - LGPD)</span>
                </div>
            </div>

            <!-- Footer Compacto com Botões -->
            <div class="sticky bottom-0 -mx-5 -mb-4 mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/80 bg-white/95 px-5 py-2.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10">
                <div class="flex flex-wrap items-center gap-2">
                    <BaseButton
                        variant="primary"
                        size="sm"
                        title="Abrir via oficial para impressão e assinatura manuscrita (física)"
                        @click="downloadTermo"
                    >
                        <Printer class="mr-1.5 h-3.5 w-3.5" />
                        Imprimir Termo (Manuscrita)
                    </BaseButton>

                    <BaseButton
                        variant="outline"
                        size="sm"
                        title="Baixar PDF oficial para assinatura eletrônica no GOV.BR"
                        @click="downloadTermoPdf"
                    >
                        <Download class="mr-1.5 h-3.5 w-3.5 text-indigo-600 dark:text-indigo-400" />
                        Baixar PDF (GOV.BR)
                    </BaseButton>

                    <BaseButton
                        variant="outline"
                        size="sm"
                        @click="$emit('manage-term', details.aluno)"
                    >
                        <UploadCloud class="mr-1.5 h-3.5 w-3.5 text-teal-600" />
                        {{ details.aluno.matricula_ativa?.termo_assinado_path ? 'Ver / Substituir Termo Assinado' : 'Anexar Termo Assinado' }}
                    </BaseButton>
                </div>

                <BaseButton
                    variant="danger-outline"
                    size="sm"
                    @click="$emit('close')"
                >
                    Fechar
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
