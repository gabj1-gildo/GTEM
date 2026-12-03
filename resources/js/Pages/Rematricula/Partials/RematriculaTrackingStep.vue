<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import type { RematriculaTrackingResult } from '@/types/rematricula';
import {
    AlertCircle,
    ArrowLeft,
    Bus,
    Calendar,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    Download,
    FileText,
    GraduationCap,
    MapPin,
    Printer,
    Search,
    ShieldCheck,
    UserCheck,
    Users,
    XCircle,
} from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';

const props = defineProps<{
    initialProtocol?: string;
    initialCpf?: string;
}>();

const emit = defineEmits<{
    (e: 'back-to-apply'): void;
}>();

const form = ref({
    protocolo: props.initialProtocol || '',
    cpf_responsavel: props.initialCpf || '',
});
const loading = ref(false);
const errorMessage = ref<string | null>(null);
const trackingData = ref<RematriculaTrackingResult | null>(null);
const copied = ref(false);

const onCpfInput = (e: Event) => {
    const val = (e.target as HTMLInputElement).value;
    let clean = val.replace(/\D/g, '').slice(0, 11);
    if (clean.length > 9) {
        clean = clean.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
    } else if (clean.length > 6) {
        clean = clean.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
    } else if (clean.length > 3) {
        clean = clean.replace(/(\d{3})(\d{1,3})/, '$1.$2');
    }
    form.value.cpf_responsavel = clean;
};

const handleSearch = async () => {
    if (!form.value.protocolo.trim() || !form.value.cpf_responsavel.trim()) {
        errorMessage.value = 'Por favor, informe tanto o número do protocolo quanto o CPF do responsável legal.';
        return;
    }

    loading.value = true;
    errorMessage.value = null;

    try {
        const response = await fetch(route('rematricula.acompanhar'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify({
                protocolo: form.value.protocolo.trim(),
                cpf_responsavel: form.value.cpf_responsavel.trim(),
            }),
        });

        if (response.ok) {
            trackingData.value = await response.json();
        } else {
            const err = await response.json();
            errorMessage.value = err.errors?.protocolo?.[0] || err.errors?.cpf_responsavel?.[0] || err.message || 'Solicitação não localizada com o Protocolo e CPF informados.';
            trackingData.value = null;
        }
    } catch (e) {
        errorMessage.value = 'Erro de comunicação com a SEMED. Verifique sua conexão e tente novamente.';
    } finally {
        loading.value = false;
    }
};

const handleReset = () => {
    trackingData.value = null;
    form.value.protocolo = '';
    form.value.cpf_responsavel = '';
    errorMessage.value = null;
};

const copyProtocol = async (prot: string) => {
    try {
        await navigator.clipboard.writeText(prot);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch (e) {
        // Fallback
    }
};

const printReceipt = () => {
    window.print();
};

onMounted(() => {
    if (form.value.protocolo.trim() && form.value.cpf_responsavel.trim()) {
        handleSearch();
    }
});

watch(
    () => [props.initialProtocol, props.initialCpf],
    ([newProt, newCpf]) => {
        if (newProt) form.value.protocolo = newProt;
        if (newCpf) form.value.cpf_responsavel = newCpf;
        if (form.value.protocolo.trim() && form.value.cpf_responsavel.trim()) {
            handleSearch();
        }
    }
);
</script>

<template>
    <div class="space-y-6 w-full max-w-full overflow-hidden">
        <!-- 1. Painel de Busca de Protocolo (Corporate Search) -->
        <div v-if="!trackingData" class="rounded-xl border border-slate-200/90 bg-white p-4 sm:p-8 shadow-xs dark:border-slate-800 dark:bg-slate-900 transition-all w-full max-w-full overflow-hidden">
            <div class="max-w-3xl space-y-4">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                        Consultar Andamento da Solicitação de Vaga
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                        Por segurança e proteção aos dados dos estudantes (LGPD), informe o <strong>Número do Protocolo</strong> e o <strong>CPF do responsável legal</strong> cadastrado.
                    </p>
                </div>

                <form @submit.prevent="handleSearch" class="space-y-4 pt-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="relative">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                1. Número do Protocolo Oficial *
                            </label>
                            <div class="relative">
                                <input
                                    v-model="form.protocolo"
                                    type="text"
                                    inputmode="text"
                                    autocapitalize="characters"
                                    placeholder="Ex: GTEM-0001/2026-R"
                                    class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-4 pr-10 text-xs sm:text-sm text-slate-900 focus:border-[#0F2942] focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white uppercase"
                                    required
                                />
                                <div class="absolute right-3 top-3 text-slate-400 pointer-events-none">
                                    <FileText class="h-4 w-4" />
                                </div>
                            </div>
                            <span class="text-[11px] text-slate-400 mt-1 block">Conforme emitido no comprovante</span>
                        </div>

                        <div class="relative">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                2. CPF do Responsável Legal *
                            </label>
                            <div class="relative">
                                <input
                                    :value="form.cpf_responsavel"
                                    type="text"
                                    inputmode="numeric"
                                    placeholder="000.000.000-00"
                                    maxlength="14"
                                    class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-4 pr-10 text-xs sm:text-sm text-slate-900 focus:border-[#0F2942] focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    required
                                    @input="onCpfInput"
                                />
                                <div class="absolute right-3 top-3 text-slate-400 pointer-events-none">
                                    <UserCheck class="h-4 w-4" />
                                </div>
                            </div>
                            <span class="text-[11px] text-slate-400 mt-1 block">Titular que assinou a solicitação</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <BaseButton
                            type="button"
                            variant="outline"
                            class="py-2.5 min-h-[44px] text-xs sm:text-sm"
                            @click="$emit('back-to-apply')"
                        >
                            <ArrowLeft class="mr-1.5 h-4 w-4" />
                            Voltar
                        </BaseButton>

                        <BaseButton
                            type="submit"
                            variant="primary"
                            :loading="loading"
                            class="px-6 py-2.5 min-h-[44px] font-bold shadow-xs text-xs sm:text-sm"
                        >
                            <Search class="mr-2 h-4 w-4" />
                            Consultar Solicitação
                        </BaseButton>
                    </div>
                </form>

                <!-- Mensagem de Erro de Busca -->
                <div
                    v-if="errorMessage"
                    class="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
                >
                    <AlertCircle class="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400 mt-0.5" />
                    <div>
                        <strong class="font-bold block">Solicitação não localizada</strong>
                        <span>{{ errorMessage }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-[11px] text-slate-400 pt-1">
                    <ShieldCheck class="h-3.5 w-3.5 text-emerald-600" />
                    <span>Ambiente público oficial seguro com dados protegidos pela LGPD.</span>
                </div>
            </div>
        </div>

        <!-- 2. Visualização Corporativa Completa do Protocolo Encontrado -->
        <div v-else class="space-y-6 animate-fade-in">
            <!-- Barra Superior com Ações -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 shadow-2xs print:hidden">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 text-xs font-bold text-[#0F2942] hover:underline dark:text-blue-400"
                    @click="handleReset"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Fazer outra consulta de protocolo</span>
                </button>

                <div class="flex items-center gap-2">
                    <BaseButton
                        variant="outline"
                        size="sm"
                        @click="printReceipt"
                    >
                        <Printer class="mr-1.5 h-4 w-4 text-slate-500" />
                        Imprimir Situação
                    </BaseButton>

                    <BaseButton
                        variant="primary"
                        size="sm"
                        @click="$emit('back-to-apply')"
                    >
                        Nova Inscrição
                    </BaseButton>
                </div>
            </div>

            <!-- Card Resumo do Protocolo (Layout Executivo) -->
            <div class="rounded-xl border border-slate-200/90 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900 overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/80 p-5 dark:border-slate-800 dark:bg-slate-850 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                Requerimento Familiar Oficial
                            </span>
                            <span class="rounded bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-700 dark:text-slate-300">
                                Ano Letivo {{ trackingData.ano_letivo_alvo }}
                            </span>
                        </div>
                        <div class="flex items-center gap-3 mt-1">
                            <h2 class="text-xl sm:text-2xl font-black font-mono tracking-wider text-[#0F2942] dark:text-white">
                                {{ trackingData.protocolo }}
                            </h2>
                            <button
                                type="button"
                                class="rounded p-1 text-slate-400 hover:bg-slate-200 hover:text-slate-700 transition"
                                title="Copiar Protocolo"
                                @click="copyProtocol(trackingData.protocolo)"
                            >
                                <Check v-if="copied" class="h-4 w-4 text-emerald-600" />
                                <Copy v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Data de envio: {{ trackingData.data_envio }} • Localidade: {{ trackingData.bairro_comunidade }}
                        </p>
                    </div>

                    <div>
                        <span
                            :class="[
                                'inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-bold uppercase tracking-wider',
                                trackingData.status === 'HOMOLOGADO'
                                    ? 'bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : trackingData.status === 'RECUSADO'
                                    ? 'bg-rose-100 text-rose-800 border border-rose-300 dark:bg-rose-950/60 dark:text-rose-300'
                                    : 'bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-950/60 dark:text-amber-300',
                            ]"
                        >
                            <CheckCircle2 v-if="trackingData.status === 'HOMOLOGADO'" class="h-4 w-4" />
                            <XCircle v-else-if="trackingData.status === 'RECUSADO'" class="h-4 w-4" />
                            <Clock v-else class="h-4 w-4" />
                            <span>{{ trackingData.status_label }}</span>
                        </span>
                    </div>
                </div>

                <!-- Detalhes do Responsável -->
                <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-100 dark:divide-slate-800 p-4 text-xs">
                    <div class="sm:pr-4">
                        <span class="text-slate-400 block text-[10px] uppercase tracking-wider">Responsável Legal:</span>
                        <strong class="text-slate-900 dark:text-white font-bold">{{ trackingData.responsavel_nome }}</strong>
                    </div>
                    <div class="sm:px-4 pt-2 sm:pt-0">
                        <span class="text-slate-400 block text-[10px] uppercase tracking-wider">CPF Protegido:</span>
                        <strong class="font-mono text-slate-800 dark:text-slate-200">{{ trackingData.responsavel_cpf_mascarado }}</strong>
                    </div>
                    <div class="sm:pl-4 pt-2 sm:pt-0">
                        <span class="text-slate-400 block text-[10px] uppercase tracking-wider">Ponto / Bairro de Embarque:</span>
                        <strong class="text-slate-800 dark:text-slate-200">{{ trackingData.bairro_comunidade }}</strong>
                    </div>
                </div>

                <!-- Parecer da SEMED (se houver) -->
                <div
                    v-if="trackingData.observacoes_semed"
                    :class="[
                        'p-4 border-t text-xs',
                        trackingData.status === 'RECUSADO'
                            ? 'bg-rose-50 border-rose-200 text-rose-900 dark:bg-rose-950/30 dark:border-rose-900 dark:text-rose-200'
                            : 'bg-blue-50 border-blue-200 text-blue-900 dark:bg-blue-950/30 dark:border-blue-900 dark:text-blue-200',
                    ]"
                >
                    <div class="flex items-start gap-2">
                        <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
                        <div>
                            <strong class="font-bold">Parecer Técnico da SEMED:</strong>
                            <p class="mt-0.5 whitespace-pre-line leading-relaxed">{{ trackingData.observacoes_semed }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grade de Conteúdo: Timeline à Esquerda + Estudantes à Direita -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Coluna Esquerda (4 cols): Linha do Tempo -->
                <div class="lg:col-span-4 rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center gap-2 border-b border-slate-100 pb-3 dark:border-slate-800">
                        <Clock class="h-4 w-4 text-[#0F2942] dark:text-blue-400" />
                        Linha do Tempo do Atendimento
                    </h4>

                    <div class="relative border-l border-slate-200 dark:border-slate-700 ml-3 space-y-6 pb-2 text-xs">
                        <div
                            v-for="item in trackingData.timeline"
                            :key="item.step"
                            class="relative pl-5"
                        >
                            <div
                                :class="[
                                    'absolute -left-[13px] top-0.5 flex h-6 w-6 items-center justify-center rounded-full border text-[11px] font-bold',
                                    item.concluido
                                        ? item.alerta
                                            ? 'border-rose-500 bg-rose-500 text-white'
                                            : 'border-emerald-600 bg-emerald-600 text-white'
                                        : 'border-slate-300 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-800'
                                ]"
                            >
                                <CheckCircle2 v-if="item.concluido && !item.alerta" class="h-3.5 w-3.5" />
                                <XCircle v-else-if="item.concluido && item.alerta" class="h-3.5 w-3.5" />
                                <span v-else>{{ item.step }}</span>
                            </div>

                            <div>
                                <h5 class="font-bold text-slate-900 dark:text-white leading-tight">
                                    {{ item.titulo }}
                                </h5>
                                <span v-if="item.data" class="text-[10px] text-slate-400 font-mono block">
                                    {{ item.data }}
                                </span>
                                <p class="text-slate-500 dark:text-slate-400 text-[11px] mt-0.5 leading-relaxed">
                                    {{ item.descricao }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Coluna Direita (8 cols): Estudantes e Termos de Autorização -->
                <div class="lg:col-span-8 space-y-4">
                    <div class="border-b border-slate-200/80 pb-3 dark:border-slate-800 flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center gap-2">
                            <GraduationCap class="h-4 w-4 text-emerald-600" />
                            Estudantes Beneficiários ({{ trackingData.dependentes.length }})
                        </h4>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="filho in trackingData.dependentes"
                            :key="filho.id"
                            class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900 space-y-3"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3 dark:border-slate-800">
                                <div>
                                    <h5 class="text-sm font-bold text-slate-900 dark:text-white leading-tight">
                                        {{ filho.aluno_nome }}
                                    </h5>
                                    <span class="text-xs text-slate-500">
                                        {{ filho.escola_nome }} • Turno {{ filho.turno }} {{ filho.serie ? `(${filho.serie})` : '' }}
                                    </span>
                                </div>

                                <span
                                    :class="[
                                        'inline-flex items-center rounded px-2.5 py-1 text-[11px] font-semibold',
                                        filho.status === 'HOMOLOGADO'
                                            ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300'
                                            : filho.status === 'FILA_ESPERA'
                                            ? 'bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300'
                                            : filho.status === 'RECUSADO'
                                            ? 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300'
                                            : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300',
                                    ]"
                                >
                                    {{ filho.status_label }}
                                </span>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 text-slate-700 dark:text-slate-300 font-medium">
                                        <Bus class="h-4 w-4 text-emerald-600 shrink-0" />
                                        <span>Linha: <strong>{{ filho.linha_nome }}</strong></span>
                                    </div>
                                    <div v-if="filho.numero_termo" class="text-emerald-700 dark:text-emerald-400 font-mono text-[11px] font-bold">
                                        Termo de Autorização: {{ filho.numero_termo }}
                                    </div>
                                </div>

                                <div class="print:hidden w-full sm:w-auto">
                                    <a
                                        :href="route('rematricula.termo-pdf', { protocolo: trackingData.protocolo, item: filho.id })"
                                        target="_blank"
                                        class="w-full sm:w-auto min-h-[44px] flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#0F2942] shadow-2xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition"
                                    >
                                        <Download class="h-3.5 w-3.5 text-emerald-600" />
                                        <span>Termo Oficial (PDF)</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
