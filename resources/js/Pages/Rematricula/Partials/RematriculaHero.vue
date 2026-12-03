<script setup lang="ts">
import { CheckCircle2, Clock, FileText, PlusCircle, ShieldCheck } from 'lucide-vue-next';

defineProps<{
    step: number;
    activeTab: 'apply' | 'track';
}>();

defineEmits<{
    (e: 'change-tab', tab: 'apply' | 'track'): void;
}>();
</script>

<template>
    <div class="relative overflow-hidden rounded-md bg-[#0F2942] bg-gradient-to-r from-[#0F2942] via-[#163D63] to-[#215B92] p-6 text-white shadow-xs sm:p-8 border border-[#0F2942]">
        <!-- Detalhe decorativo sutil de fundo -->
        <div class="absolute -right-10 -bottom-10 h-64 w-64 rounded-full bg-emerald-500/10 blur-3xl pointer-events-none" />

        <div class="relative z-10 max-w-3xl space-y-4">
            <!-- Selo Oficial -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex items-center gap-2 rounded-md border border-emerald-400/30 bg-emerald-500/20 px-3 py-1 text-xs font-semibold text-emerald-200 backdrop-blur-md">
                    <ShieldCheck class="h-4 w-4 text-emerald-400" />
                    Portal Oficial da SEMED Pirapora/MG • Ano Letivo 2026
                </div>

                <!-- Seletor de Modo: Nova Solicitação vs Acompanhar -->
                <div class="inline-flex rounded-lg bg-black/30 p-1 backdrop-blur-md border border-white/10 text-xs">
                    <button
                        type="button"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-bold transition',
                            activeTab === 'apply'
                                ? 'bg-white text-[#0F2942] shadow-xs'
                                : 'text-slate-300 hover:text-white',
                        ]"
                        @click="$emit('change-tab', 'apply')"
                    >
                        <PlusCircle class="h-3.5 w-3.5" />
                        <span>Nova Solicitação</span>
                    </button>

                    <button
                        type="button"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-bold transition',
                            activeTab === 'track'
                                ? 'bg-white text-[#0F2942] shadow-xs'
                                : 'text-slate-300 hover:text-white',
                        ]"
                        @click="$emit('change-tab', 'track')"
                    >
                        <Clock class="h-3.5 w-3.5 text-blue-600" />
                        <span>Acompanhar Protocolo</span>
                    </button>
                </div>
            </div>

            <!-- Título e Descrição Dinâmicos -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl text-white">
                    {{ activeTab === 'apply' ? 'Solicitação de Rematrícula do Transporte Escolar' : 'Acompanhamento de Protocolo & Situação da Vaga' }}
                </h1>

                <p class="text-xs sm:text-sm leading-relaxed text-slate-200 max-w-2xl mt-1.5">
                    {{
                        activeTab === 'apply'
                            ? 'Renovação da vaga de transporte escolar para o ano letivo de 2026. Se você tem mais de um filho matriculado na rede, pode renovar a vaga de todos os irmãos em uma única solicitação (Regra Familiar).'
                            : 'Consulte a qualquer momento o status do seu pedido, vagas atribuídas aos estudantes, linha de ônibus designada e o parecer oficial da SEMED.'
                    }}
                </p>
            </div>

            <!-- Indicador de Passos para 'apply' -->
            <div v-if="activeTab === 'apply'" class="pt-2 flex flex-wrap items-center gap-2 sm:gap-3 text-xs font-semibold">
                <div
                    class="flex items-center gap-2 rounded-md px-3 py-1.5 transition"
                    :class="step === 1 ? 'bg-white text-[#0F2942] font-bold shadow-xs' : 'bg-white/10 text-slate-200'"
                >
                    <span
                        class="flex h-5 w-5 items-center justify-center rounded-full text-[11px]"
                        :class="step === 1 ? 'bg-emerald-600 text-white font-bold' : (step > 1 ? 'bg-emerald-500 text-white' : 'bg-white/20 text-white')"
                    >
                        <CheckCircle2 v-if="step > 1" class="h-3.5 w-3.5" />
                        <span v-else>1</span>
                    </span>
                    Identificação Cadastral
                </div>

                <div class="h-0.5 w-3 bg-white/20 hidden sm:block" />

                <div
                    class="flex items-center gap-2 rounded-md px-3 py-1.5 transition"
                    :class="step === 2 ? 'bg-white text-[#0F2942] font-bold shadow-xs' : 'bg-white/10 text-slate-200'"
                >
                    <span
                        class="flex h-5 w-5 items-center justify-center rounded-full text-[11px]"
                        :class="step === 2 ? 'bg-emerald-600 text-white font-bold' : (step > 2 ? 'bg-emerald-500 text-white' : 'bg-white/20 text-white')"
                    >
                        <CheckCircle2 v-if="step > 2" class="h-3.5 w-3.5" />
                        <span v-else>2</span>
                    </span>
                    Filhos & Rotas
                </div>

                <div class="h-0.5 w-3 bg-white/20 hidden sm:block" />

                <div
                    class="flex items-center gap-2 rounded-md px-3 py-1.5 transition"
                    :class="step === 3 ? 'bg-white text-[#0F2942] font-bold shadow-xs' : 'bg-white/10 text-slate-200'"
                >
                    <span
                        class="flex h-5 w-5 items-center justify-center rounded-full text-[11px]"
                        :class="step === 3 ? 'bg-emerald-600 text-white font-bold' : 'bg-white/20 text-white'"
                    >
                        3
                    </span>
                    Protocolo Emitido
                </div>
            </div>

            <!-- Indicador para 'track' -->
            <div v-else class="pt-2 flex items-center gap-2 text-xs text-blue-200">
                <FileText class="h-4 w-4 text-emerald-400" />
                <span>Consulte pelo número do protocolo de 2026 ou pelo CPF do responsável legal.</span>
            </div>
        </div>
    </div>
</template>
