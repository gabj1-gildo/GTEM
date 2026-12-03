<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { MaintenanceVehicleOption } from '@/types/maintenance';
import { usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    Clock,
    Droplet,
    Filter,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    vehicles: MaintenanceVehicleOption[];
    selectedVeiculoId?: string | number | null;
}>();

defineEmits<{
    (e: 'filter-vehicle', veiculoId: number): void;
    (e: 'open-oil-change', vehicle: MaintenanceVehicleOption): void;
}>();

const { formatPlaca, formatKm, formatDate } = useFormatters();
const page = usePage<any>();

const canRecordOilChange = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'gestor_frota', 'atendente'].includes(role);
});

const isCollapsed = ref(false);
const showAllCards = ref(false);
const localFilter = ref<'ALERTA' | 'VENCIDO' | 'ATENCAO' | 'REGULAR'>('ALERTA');

// Resetar "ver mais" ao trocar o filtro interno da seção
watch(localFilter, () => {
    showAllCards.value = false;
});

const counts = computed(() => {
    let vencidos = 0;
    let atencao = 0;
    let regular = 0;
    props.vehicles.forEach((v) => {
        if (v.status_oleo === 'VENCIDO') vencidos++;
        else if (v.status_oleo === 'ATENCAO') atencao++;
        else regular++;
    });
    return {
        alerta: vencidos + atencao,
        vencidos,
        atencao,
        regular,
    };
});

const filteredVehicles = computed(() => {
    const list = props.vehicles.filter((v) => {
        if (localFilter.value === 'ALERTA') {
            return v.status_oleo === 'VENCIDO' || v.status_oleo === 'ATENCAO';
        }
        if (localFilter.value === 'VENCIDO') {
            return v.status_oleo === 'VENCIDO';
        }
        if (localFilter.value === 'ATENCAO') {
            return v.status_oleo === 'ATENCAO';
        }
        return v.status_oleo === 'REGULAR';
    });

    return [...list].sort((a, b) => (a.saldo_km ?? 999999) - (b.saldo_km ?? 999999));
});

const visibleVehicles = computed(() => {
    if (showAllCards.value) {
        return filteredVehicles.value;
    }
    return filteredVehicles.value.slice(0, 3);
});

const hiddenCount = computed(() => Math.max(0, filteredVehicles.value.length - 3));
</script>

<template>
    <div
        class="rounded-md border border-amber-200/90 bg-amber-50/50 p-4 shadow-xs transition-all dark:border-amber-900/50 dark:bg-amber-950/20"
    >
        <!-- Cabeçalho da Seção com Filtros Internos e Botão de Encolher -->
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex rounded bg-amber-100 p-2 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300">
                        <Droplet class="h-4 w-4" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Monitoramento Preventivo de Troca de Óleo ({{ counts.alerta }} em alerta)
                        </h3>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            Acompanhamento de quilometragem por veículo (exibindo 3 cards por padrão).
                        </p>
                    </div>
                </div>

                <!-- Botão Encolher/Expandir no Mobile -->
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md border border-amber-300/80 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-amber-50 lg:hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    @click="isCollapsed = !isCollapsed"
                >
                    <span>{{ isCollapsed ? 'Expandir' : 'Encolher' }}</span>
                    <ChevronDown v-if="isCollapsed" class="h-3.5 w-3.5" />
                    <ChevronUp v-else class="h-3.5 w-3.5" />
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Filtros Rápidos Exclusivos desta Seção -->
                <div v-if="!isCollapsed" class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold transition"
                        :class="
                            localFilter === 'ALERTA'
                                ? 'border-amber-600 bg-amber-600 text-white shadow-2xs'
                                : 'border-amber-200 bg-white text-slate-700 hover:bg-amber-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'
                        "
                        @click="localFilter = 'ALERTA'"
                    >
                        <Droplet class="h-3 w-3" />
                        <span>Em Alerta ({{ counts.alerta }})</span>
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold transition"
                        :class="
                            localFilter === 'VENCIDO'
                                ? 'border-rose-600 bg-rose-600 text-white shadow-2xs'
                                : 'border-rose-200 bg-white text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:bg-slate-800 dark:text-rose-300'
                        "
                        @click="localFilter = 'VENCIDO'"
                    >
                        <AlertTriangle class="h-3 w-3" />
                        <span>Vencidos ({{ counts.vencidos }})</span>
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold transition"
                        :class="
                            localFilter === 'ATENCAO'
                                ? 'border-amber-600 bg-amber-600 text-white shadow-2xs'
                                : 'border-amber-200 bg-white text-amber-800 hover:bg-amber-50 dark:border-amber-900/60 dark:bg-slate-800 dark:text-amber-300'
                        "
                        @click="localFilter = 'ATENCAO'"
                    >
                        <Clock class="h-3 w-3" />
                        <span>Próximos ({{ counts.atencao }})</span>
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold transition"
                        :class="
                            localFilter === 'REGULAR'
                                ? 'border-emerald-600 bg-emerald-600 text-white shadow-2xs'
                                : 'border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900/60 dark:bg-slate-800 dark:text-emerald-300'
                        "
                        @click="localFilter = 'REGULAR'"
                    >
                        <CheckCircle2 class="h-3 w-3" />
                        <span>Em Dia ({{ counts.regular }})</span>
                    </button>
                </div>

                <!-- Botão Encolher/Expandir no Desktop -->
                <button
                    type="button"
                    class="hidden lg:inline-flex items-center gap-1 rounded-md border border-amber-300/80 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-amber-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-750"
                    @click="isCollapsed = !isCollapsed"
                >
                    <span>{{ isCollapsed ? 'Expandir Seção' : 'Encolher' }}</span>
                    <ChevronDown v-if="isCollapsed" class="h-3.5 w-3.5" />
                    <ChevronUp v-else class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>

        <!-- Corpo Colapsável dos Cards (Mostra 3 por padrão) -->
        <div v-if="!isCollapsed" class="mt-3.5">
            <div v-if="visibleVehicles.length > 0" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="v in visibleVehicles"
                    :key="v.id"
                    class="flex flex-col justify-between rounded-md border p-3.5 shadow-2xs transition"
                    :class="[
                        String(selectedVeiculoId) === String(v.id)
                            ? 'border-indigo-500 bg-indigo-50/40 ring-1 ring-indigo-500 dark:border-indigo-400 dark:bg-slate-800'
                            : v.status_oleo === 'VENCIDO'
                            ? 'border-rose-200 bg-white dark:border-rose-900/60 dark:bg-slate-900'
                            : v.status_oleo === 'ATENCAO'
                            ? 'border-amber-200 bg-white dark:border-amber-900/60 dark:bg-slate-900'
                            : 'border-emerald-200 bg-white dark:border-emerald-900/60 dark:bg-slate-900',
                    ]"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="shrink-0 rounded border border-slate-300 bg-slate-50 px-1.5 py-0.5 font-mono text-xs font-black text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                    {{ formatPlaca(v.placa) }}
                                </span>
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate" :title="v.modelo">
                                    {{ v.modelo }}
                                </span>
                            </div>

                            <BaseBadge
                                :variant="
                                    v.status_oleo === 'VENCIDO'
                                        ? 'danger'
                                        : v.status_oleo === 'ATENCAO'
                                        ? 'warning'
                                        : 'success'
                                "
                            >
                                <AlertTriangle v-if="v.status_oleo === 'VENCIDO'" class="mr-1 h-3 w-3" />
                                <Clock v-else-if="v.status_oleo === 'ATENCAO'" class="mr-1 h-3 w-3" />
                                <CheckCircle2 v-else class="mr-1 h-3 w-3" />
                                {{
                                    v.status_oleo === 'VENCIDO'
                                        ? 'Troca Vencida'
                                        : v.status_oleo === 'ATENCAO'
                                        ? 'Próximo da Troca'
                                        : 'Óleo em Dia'
                                }}
                            </BaseBadge>
                        </div>

                        <div class="mt-2.5 grid grid-cols-2 gap-2 rounded bg-slate-50 p-2 text-[11px] dark:bg-slate-850">
                            <div>
                                <span class="block text-slate-500 dark:text-slate-400">Odômetro Atual:</span>
                                <strong class="font-mono text-slate-900 dark:text-white">{{ formatKm(v.km_atual || 0) }}</strong>
                            </div>
                            <div>
                                <span class="block text-slate-500 dark:text-slate-400">Limite Próxima Troca:</span>
                                <strong class="font-mono text-slate-900 dark:text-white">{{ formatKm(v.km_proxima_troca || 0) }}</strong>
                            </div>
                        </div>

                        <div class="mt-2 flex items-center justify-between text-xs">
                            <span
                                class="font-bold"
                                :class="
                                    v.status_oleo === 'VENCIDO'
                                        ? 'text-rose-600 dark:text-rose-400'
                                        : v.status_oleo === 'ATENCAO'
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-emerald-700 dark:text-emerald-400'
                                "
                            >
                                {{
                                    (v.saldo_km ?? 0) <= 0
                                        ? `Excedeu ${formatKm(Math.abs(v.saldo_km ?? 0))} do limite`
                                        : `Restam ${formatKm(v.saldo_km ?? 0)}`
                                }}
                            </span>

                            <span v-if="v.data_ultima_troca" class="text-[11px] text-slate-500 dark:text-slate-400">
                                Última: {{ formatDate(v.data_ultima_troca) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold transition"
                            :class="
                                String(selectedVeiculoId) === String(v.id)
                                    ? 'bg-indigo-600 text-white'
                                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                            "
                            @click="$emit('filter-vehicle', v.id)"
                        >
                            <Filter class="h-3 w-3" />
                            <span>{{ String(selectedVeiculoId) === String(v.id) ? 'Filtrando O.S.' : 'Ver O.S. do Veículo' }}</span>
                        </button>

                        <button
                            v-if="canRecordOilChange"
                            type="button"
                            class="inline-flex items-center gap-1 rounded bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-950/70 dark:text-indigo-300 dark:hover:bg-indigo-900/60"
                            @click="$emit('open-oil-change', v)"
                        >
                            <Droplet class="h-3 w-3" />
                            <span>Registrar Troca</span>
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-else
                class="rounded-md border border-dashed border-amber-300/80 bg-white/60 p-4 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900/40 dark:text-slate-400"
            >
                Nenhum veículo encontrado nesta categoria de troca de óleo.
            </div>

            <!-- Botão Mostrar Mais / Mostrar Apenas 3 -->
            <div v-if="filteredVehicles.length > 3" class="mt-3 flex justify-center">
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-md border border-amber-300/80 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-amber-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-750"
                    @click="showAllCards = !showAllCards"
                >
                    <span v-if="!showAllCards">
                        Mostrar mais {{ hiddenCount }} veículo(s) (Total: {{ filteredVehicles.length }})
                    </span>
                    <span v-else>
                        Mostrar apenas os 3 primeiros cards
                    </span>
                    <ChevronDown v-if="!showAllCards" class="h-3.5 w-3.5" />
                    <ChevronUp v-else class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    </div>
</template>
