<script setup lang="ts">
import {
    CheckCircle2,
    Clock,
    FileText,
    HelpCircle,
    Info,
    PlusCircle,
    Route,
    Search,
    ShieldCheck,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    step: number;
    activeTab: 'apply' | 'track';
}>();

defineEmits<{
    (e: 'change-tab', tab: 'apply' | 'track'): void;
    (e: 'open-routes'): void;
    (e: 'open-faq'): void;
}>();

const stepTitle = computed(() => {
    switch (props.step) {
        case 1:
            return 'Identificação Cadastral (CPF + Código Familiar)';
        case 2:
            return 'Dependentes, Escolas & Rotas';
        case 3:
            return 'Comprovante & Protocolo Oficial';
        default:
            return '';
    }
});
</script>

<template>
    <div class="border-b border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-2xs w-full max-w-full overflow-x-hidden">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-4 sm:py-6 w-full">
            <!-- Linha 1: Contexto e Badges Institucionais -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 mb-3 sm:mb-4">
                <div class="hidden sm:flex items-center gap-1.5 sm:gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <span>Portal do Cidadão</span>
                    <span>/</span>
                    <span class="text-slate-700 dark:text-slate-200">SEMED Pirapora</span>
                    <span>/</span>
                    <span class="text-[#0F2942] dark:text-blue-400 font-bold">Transporte 2026</span>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1 sm:gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 sm:px-2.5 sm:py-1 text-[11px] sm:text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        <ShieldCheck class="h-3 w-3 sm:h-3.5 sm:w-3.5 text-emerald-600 dark:text-emerald-400" />
                        Ambiente Oficial • LGPD
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 sm:px-2.5 sm:py-1 text-[11px] sm:text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                        Ano Letivo 2026
                    </span>
                </div>
            </div>

            <!-- Linha 2: Título Executivo e Resumo -->
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-4 sm:pb-6 border-b border-slate-100 dark:border-slate-800">
                <div class="min-w-0 flex-1">
                    <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white leading-tight break-words">
                        {{ activeTab === 'apply' ? 'Solicitação de Vaga e Rematrícula Familiar' : 'Consulta e Acompanhamento de Protocolo' }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-3xl leading-relaxed">
                        {{
                            activeTab === 'apply'
                                ? 'Renovação do transporte escolar gratuito para estudantes da zona rural, comunidades ribeirinhas e polos municipais de Pirapora. Pela Regra Familiar, a solicitação abrange todos os irmãos em um único protocolo.'
                                : 'Acompanhe a situação do requerimento da sua família, parecer oficial da SEMED, linha escolar atribuída e emita a 2ª via do Termo de Adesão.'
                        }}
                    </p>
                </div>

                <!-- Abas Corporativas / Segmented Control com Suporte Mobile-First -->
                <div class="w-full lg:w-auto flex flex-col gap-2 shrink-0 max-w-full">
                    <div class="grid grid-cols-2 lg:flex items-center gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 w-full lg:w-auto">
                        <button
                            type="button"
                            :class="[
                                'inline-flex items-center justify-center gap-1.5 sm:gap-2 rounded-lg px-2 sm:px-4 py-2.5 sm:py-2 text-xs font-bold transition-all min-h-[44px] lg:min-h-0 cursor-pointer',
                                activeTab === 'apply'
                                    ? 'bg-white text-[#0F2942] shadow-xs dark:bg-slate-900 dark:text-white'
                                    : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white',
                            ]"
                            @click="$emit('change-tab', 'apply')"
                        >
                            <PlusCircle class="h-4 w-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                            <span class="truncate">Solicitar</span>
                        </button>

                        <button
                            type="button"
                            :class="[
                                'inline-flex items-center justify-center gap-1.5 sm:gap-2 rounded-lg px-2 sm:px-4 py-2.5 sm:py-2 text-xs font-bold transition-all min-h-[44px] lg:min-h-0 cursor-pointer',
                                activeTab === 'track'
                                    ? 'bg-white text-[#0F2942] shadow-xs dark:bg-slate-900 dark:text-white'
                                    : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white',
                            ]"
                            @click="$emit('change-tab', 'track')"
                        >
                            <Search class="h-4 w-4 text-blue-600 dark:text-blue-400 shrink-0" />
                            <span class="truncate">Acompanhar</span>
                        </button>

                        <button
                            type="button"
                            class="hidden lg:inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition cursor-pointer"
                            @click="$emit('open-routes')"
                        >
                            <Route class="h-4 w-4 text-amber-500" />
                            <span>Linhas & Rotas</span>
                        </button>

                        <button
                            type="button"
                            class="hidden lg:inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition cursor-pointer"
                            @click="$emit('open-faq')"
                        >
                            <HelpCircle class="h-4 w-4 text-purple-500" />
                            <span>Dúvidas</span>
                        </button>
                    </div>

                    <!-- Chips de Atalho Secundário no Mobile -->
                    <div class="sm:hidden grid grid-cols-2 gap-2 w-full">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 min-h-[40px] cursor-pointer"
                            @click="$emit('open-routes')"
                        >
                            <Route class="h-3.5 w-3.5 text-amber-500 shrink-0" />
                            <span class="truncate">Linhas & Rotas</span>
                        </button>

                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 min-h-[40px] cursor-pointer"
                            @click="$emit('open-faq')"
                        >
                            <HelpCircle class="h-3.5 w-3.5 text-purple-500 shrink-0" />
                            <span class="truncate">Dúvidas & Ajuda</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Linha 3: Stepper de Progresso (quando activeTab === 'apply') -->
            <div v-if="activeTab === 'apply'" class="pt-3 sm:pt-5 w-full">
                <!-- Stepper Compacto Mobile (1 Linha + Barra Segmentada) -->
                <div class="sm:hidden space-y-2 w-full max-w-full overflow-hidden">
                    <div class="flex items-center justify-between text-xs min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0 flex-1 mr-2">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0F2942] text-[10px] font-bold text-white dark:bg-blue-600">
                                {{ step }}
                            </span>
                            <span class="font-bold text-slate-800 dark:text-slate-200 shrink-0">Passo {{ step }}:</span>
                            <span class="font-medium text-slate-500 dark:text-slate-400 truncate text-[11px]">
                                {{ stepTitle }}
                            </span>
                        </div>
                        <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 shrink-0">
                            {{ Math.round((step / 3) * 100) }}%
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-1.5 h-1.5 w-full">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="step >= 1 ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700'"
                        />
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="step >= 2 ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700'"
                        />
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="step >= 3 ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700'"
                        />
                    </div>
                </div>

                <!-- Stepper Desktop (3 Cards Horizontais Estruturados) -->
                <nav aria-label="Progresso da Solicitação" class="hidden sm:block">
                    <ol class="grid grid-cols-3 gap-4 sm:gap-6">
                        <!-- Etapa 1 -->
                        <li class="relative flex items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border text-xs font-bold transition-all"
                                :class="[
                                    step === 1
                                        ? 'border-[#0F2942] bg-[#0F2942] text-white shadow-xs dark:border-blue-500 dark:bg-blue-600'
                                        : step > 1
                                        ? 'border-emerald-600 bg-emerald-600 text-white'
                                        : 'border-slate-300 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-800'
                                ]"
                            >
                                <CheckCircle2 v-if="step > 1" class="h-5 w-5" />
                                <span v-else>1</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Etapa 01</span>
                                <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200">
                                    Identificação Cadastral
                                </span>
                            </div>
                        </li>

                        <!-- Etapa 2 -->
                        <li class="relative flex items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border text-xs font-bold transition-all"
                                :class="[
                                    step === 2
                                        ? 'border-[#0F2942] bg-[#0F2942] text-white shadow-xs dark:border-blue-500 dark:bg-blue-600'
                                        : step > 2
                                        ? 'border-emerald-600 bg-emerald-600 text-white'
                                        : 'border-slate-300 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-800'
                                ]"
                            >
                                <CheckCircle2 v-if="step > 2" class="h-5 w-5" />
                                <span v-else>2</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Etapa 02</span>
                                <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200">
                                    Dependentes, Escolas & Rotas
                                </span>
                            </div>
                        </li>

                        <!-- Etapa 3 -->
                        <li class="relative flex items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border text-xs font-bold transition-all"
                                :class="[
                                    step === 3
                                        ? 'border-emerald-600 bg-emerald-600 text-white shadow-xs'
                                        : 'border-slate-300 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-800'
                                ]"
                            >
                                <CheckCircle2 v-if="step === 3" class="h-5 w-5" />
                                <span v-else>3</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Etapa 03</span>
                                <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200">
                                    Comprovante & Protocolo
                                </span>
                            </div>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</template>
