<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseInput from '@/Components/BaseInput.vue';
import type { BairroItem, EscolaItem, LinhaItem } from '@/types/rematricula';
import { Bus, MapPin, Route, School, Search, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    show: boolean;
    linhas: LinhaItem[];
    bairros: BairroItem[];
    escolas: EscolaItem[];
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const search = ref('');
const selectedTipo = ref<'TODOS' | 'RURAL' | 'URBANO' | 'MISTO'>('TODOS');

const filteredLinhas = computed(() => {
    return props.linhas.filter((linha) => {
        // Filtro por tipo
        if (selectedTipo.value !== 'TODOS' && linha.tipo_itinerario !== selectedTipo.value) {
            return false;
        }

        // Filtro por termo de busca
        if (!search.value.trim()) return true;
        const term = search.value.toLowerCase();

        const matchNome = linha.nome.toLowerCase().includes(term);
        const matchBairros = linha.bairros?.some((b) => b.nome.toLowerCase().includes(term)) ?? false;
        const matchEscolas = linha.escolas?.some((e) => e.nome.toLowerCase().includes(term)) ?? false;

        return matchNome || matchBairros || matchEscolas;
    });
});
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-slate-950/70 backdrop-blur-sm animate-fade-in"
        @click.self="$emit('close')"
    >
        <div class="relative w-full max-w-4xl max-h-[95vh] sm:max-h-[90vh] flex flex-col rounded-2xl bg-white shadow-2xl border border-slate-200 dark:bg-slate-900 dark:border-slate-800 overflow-hidden">
            <!-- Cabeçalho do Modal -->
            <div class="flex items-center justify-between border-b border-slate-200/80 bg-slate-50/80 px-4 py-3 sm:px-6 sm:py-4 dark:border-slate-800 dark:bg-slate-850">
                <div class="flex items-center gap-2.5 sm:gap-3">
                    <div class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl bg-amber-400/20 text-amber-700 dark:bg-amber-400/10 dark:text-amber-400 border border-amber-400/30 shrink-0">
                        <Route class="h-4 w-4 sm:h-5 sm:w-5" />
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-tight">
                            Linhas e Itinerários Municipais
                        </h3>
                        <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                            Consulte as rotas escolares ativas, comunidades atendidas e escolas de destino.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    class="rounded-lg p-2 min-w-[40px] min-h-[40px] flex items-center justify-center text-slate-400 hover:bg-slate-200 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200 transition"
                    @click="$emit('close')"
                    aria-label="Fechar"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Filtros e Busca Mobile-Friendly -->
            <div class="border-b border-slate-200/80 p-3 sm:p-4 sm:px-6 bg-white dark:bg-slate-900 dark:border-slate-800 space-y-2.5 sm:space-y-3">
                <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
                    <div class="flex-1 relative">
                        <Search class="absolute left-3 top-3 h-4 w-4 text-slate-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Buscar por nome da linha, bairro ou escola..."
                            class="w-full min-h-[42px] rounded-lg border border-slate-300 bg-slate-50 py-2 pl-9 pr-4 text-xs text-slate-900 focus:border-amber-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>

                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs font-semibold">
                        <button
                            type="button"
                            class="rounded-lg px-3 py-2 min-h-[38px] shrink-0 transition"
                            :class="selectedTipo === 'TODOS' ? 'bg-[#0F2942] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                            @click="selectedTipo = 'TODOS'"
                        >
                            Todas ({{ linhas.length }})
                        </button>
                        <button
                            type="button"
                            class="rounded-lg px-3 py-2 min-h-[38px] shrink-0 transition"
                            :class="selectedTipo === 'RURAL' ? 'bg-[#0F2942] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                            @click="selectedTipo = 'RURAL'"
                        >
                            Rurais
                        </button>
                        <button
                            type="button"
                            class="rounded-lg px-3 py-2 min-h-[38px] shrink-0 transition"
                            :class="selectedTipo === 'URBANO' ? 'bg-[#0F2942] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                            @click="selectedTipo = 'URBANO'"
                        >
                            Urbanas
                        </button>
                        <button
                            type="button"
                            class="rounded-lg px-3 py-2 min-h-[38px] shrink-0 transition"
                            :class="selectedTipo === 'MISTO' ? 'bg-[#0F2942] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                            @click="selectedTipo = 'MISTO'"
                        >
                            Mistas
                        </button>
                    </div>
                </div>
            </div>

            <!-- Lista de Linhas -->
            <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-3 bg-slate-50/50 dark:bg-slate-950/40">
                <div v-if="filteredLinhas.length === 0" class="text-center py-12 text-slate-400">
                    <Bus class="h-10 w-10 mx-auto text-slate-300 dark:text-slate-600 mb-2" />
                    <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Nenhuma linha encontrada</p>
                    <p class="text-xs text-slate-400">Tente ajustar o termo de pesquisa ou o filtro de categoria.</p>
                </div>

                <div
                    v-for="linha in filteredLinhas"
                    :key="linha.id"
                    class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs transition hover:border-amber-400/50 hover:shadow-sm dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3 dark:border-slate-800/80">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400 font-bold">
                                <Bus class="h-5 w-5" />
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ linha.nome }}
                                </h4>
                                <span class="text-[11px] text-slate-500">Linha Municipal de Transporte Escolar</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <BaseBadge :variant="linha.tipo_itinerario === 'RURAL' ? 'warning' : 'info'">
                                {{ linha.tipo_itinerario }}
                            </BaseBadge>
                        </div>
                    </div>

                    <!-- Escolas e Bairros Atendidos -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3 pt-1 text-xs">
                        <!-- Escolas -->
                        <div class="space-y-1.5">
                            <span class="font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5 text-[11px] uppercase tracking-wider">
                                <School class="h-3.5 w-3.5 text-blue-600" />
                                Escolas Atendidas
                            </span>
                            <div v-if="linha.escolas && linha.escolas.length > 0" class="flex flex-wrap gap-1">
                                <span
                                    v-for="esc in linha.escolas"
                                    :key="esc.id"
                                    class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700"
                                >
                                    {{ esc.nome }}
                                </span>
                            </div>
                            <span v-else class="text-[11px] text-slate-400 italic">Múltiplas escolas sob demanda</span>
                        </div>

                        <!-- Bairros / Comunidades -->
                        <div class="space-y-1.5">
                            <span class="font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5 text-[11px] uppercase tracking-wider">
                                <MapPin class="h-3.5 w-3.5 text-emerald-600" />
                                Bairros / Comunidades Rurais
                            </span>
                            <div v-if="linha.bairros && linha.bairros.length > 0" class="flex flex-wrap gap-1">
                                <span
                                    v-for="b in linha.bairros"
                                    :key="b.id"
                                    class="rounded bg-emerald-50 px-2 py-0.5 text-[11px] text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"
                                >
                                    {{ b.nome }}
                                </span>
                            </div>
                            <span v-else class="text-[11px] text-slate-400 italic">Itinerário direto / polo central</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rodapé do Modal -->
            <div class="border-t border-slate-200/80 bg-slate-50 px-6 py-3.5 text-right dark:border-slate-800 dark:bg-slate-850">
                <button
                    type="button"
                    class="rounded-lg bg-[#0F2942] px-4 py-2 text-xs font-bold text-white hover:bg-[#163D63] transition shadow-xs"
                    @click="$emit('close')"
                >
                    Fechar Consulta
                </button>
            </div>
        </div>
    </div>
</template>

