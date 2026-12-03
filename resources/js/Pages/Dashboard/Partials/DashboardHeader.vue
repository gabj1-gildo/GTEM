<script setup lang="ts">
import Dropdown from '@/Components/Dropdown.vue';
import { router, usePage } from '@inertiajs/vue3';
import { Calendar, ChevronDown } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const anoLetivoInfo = computed(() => (page.props as any).ano_letivo);
const anoSelecionado = computed(() => anoLetivoInfo.value?.selecionado ?? 2026);
const anoAtivo = computed(() => anoLetivoInfo.value?.ativo ?? 2026);
const anosDisponiveis = computed(() => anoLetivoInfo.value?.anos ?? []);

const trocarAnoLetivo = (ano: number) => {
    router.post(route('ano-letivo.selecionar'), { ano }, { preserveScroll: true });
};

const hojeFormatado = computed(() => {
    return new Intl.DateTimeFormat('pt-BR', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());
});
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <!-- Lado Esquerdo: Breadcrumb e Títulos -->
        <div>
            <!-- Breadcrumbs -->
            <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-1.5 font-medium">
                <span class="text-blue-600 hover:underline cursor-pointer">Início</span>
                <span>/</span>
                <span class="text-slate-600 dark:text-slate-300">Painel geral</span>
            </nav>

            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Painel do Transporte Escolar
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Visão geral dos serviços e indicadores da rede municipal.
            </p>
        </div>

        <!-- Lado Direito: Seletor de Ano Letivo, Status e Data -->
        <div class="flex flex-col sm:items-end gap-1.5">
            <div class="flex items-center gap-2">
                <!-- Dropdown do Ano Letivo -->
                <div class="relative">
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                type="button"
                                class="flex items-center gap-2 rounded border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition"
                            >
                                <Calendar class="h-3.5 w-3.5 text-slate-500" />
                                <span>Ano letivo {{ anoSelecionado }}</span>
                                <ChevronDown class="h-3 w-3 text-slate-400" />
                            </button>
                        </template>

                        <template #content>
                            <div class="border-b border-slate-100 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:border-slate-800">
                                Selecionar Ano Letivo
                            </div>
                            <button
                                v-for="item in anosDisponiveis"
                                :key="item.ano"
                                type="button"
                                class="flex w-full items-center justify-between px-3 py-2 text-left text-xs transition hover:bg-slate-50 dark:hover:bg-slate-800"
                                :class="item.ano === anoSelecionado ? 'font-bold text-blue-600 bg-blue-50/50 dark:bg-blue-950/50 dark:text-blue-400' : 'text-slate-700 dark:text-slate-300'"
                                @click="trocarAnoLetivo(item.ano)"
                            >
                                <span>Ano {{ item.ano }}</span>
                                <span v-if="item.ano === anoSelecionado" class="text-blue-600">✓</span>
                            </button>
                        </template>
                    </Dropdown>
                </div>

                <!-- Badge de Status Ativo -->
                <div
                    class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-semibold shadow-xs"
                    :class="anoSelecionado === anoAtivo
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-400'
                        : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-400'"
                >
                    <span
                        class="h-2 w-2 rounded-full"
                        :class="anoSelecionado === anoAtivo ? 'bg-emerald-500' : 'bg-amber-500'"
                    />
                    <span>{{ anoSelecionado === anoAtivo ? 'Ativo' : 'Histórico' }}</span>
                </div>
            </div>

            <!-- Data Formatada -->
            <span class="text-xs text-slate-400 font-medium">
                {{ hojeFormatado }}
            </span>
        </div>
    </div>
</template>
