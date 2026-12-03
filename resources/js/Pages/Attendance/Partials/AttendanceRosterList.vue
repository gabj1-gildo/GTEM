<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type {
    AttendanceSchoolOption,
    StudentAttendanceItem,
} from '@/types/attendance';
import {
    AlertTriangle,
    Check,
    Eye,
    MapPin,
    Phone,
    School,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AttendanceFilterBar from './AttendanceFilterBar.vue';

const props = defineProps<{
    passengers: StudentAttendanceItem[];
    schools?: AttendanceSchoolOption[];
}>();

const emit = defineEmits<{
    (e: 'toggle-present', matriculaId: number, present: boolean): void;
    (e: 'update-justificativa', matriculaId: number, val: string): void;
    (e: 'view-history', passenger: StudentAttendanceItem): void;
}>();

const searchQuery = ref('');
const selectedSchoolId = ref('');
const selectedStatus = ref<'ALL' | 'PRESENT' | 'ABSENT' | 'RISK'>('ALL');

// Lista única de escolas presentes nos passageiros desta linha
const availableSchools = computed(() => {
    if (props.schools && props.schools.length > 0) {
        return props.schools;
    }
    const map = new Map<number, string>();
    props.passengers.forEach((p) => {
        if (p.escola_id) {
            map.set(p.escola_id, p.escola_nome);
        }
    });
    return Array.from(map.entries()).map(([id, nome]) => ({ id, nome }));
});

const filterCounts = computed(() => {
    const total = props.passengers.length;
    let presentes = 0;
    let ausentes = 0;
    let risco = 0;

    props.passengers.forEach((p) => {
        if (p.presente) presentes++;
        else ausentes++;
        if (p.risco_evasao || p.cancelado_15_faltas) risco++;
    });

    return {
        total,
        presentes,
        ausentes,
        risco,
        filtrados: filteredPassengers.value.length,
    };
});

const filteredPassengers = computed(() => {
    return props.passengers.filter((p) => {
        // Filtro por nome
        if (searchQuery.value.trim()) {
            const query = searchQuery.value.toLowerCase();
            const matchNome = p.aluno_nome.toLowerCase().includes(query);
            const matchResp = p.responsavel_nome.toLowerCase().includes(query);
            if (!matchNome && !matchResp) return false;
        }

        // Filtro por Escola
        if (selectedSchoolId.value) {
            if (p.escola_id && String(p.escola_id) !== selectedSchoolId.value) {
                return false;
            }
        }

        // Filtro por Status
        if (selectedStatus.value === 'PRESENT' && !p.presente) return false;
        if (selectedStatus.value === 'ABSENT' && p.presente) return false;
        if (selectedStatus.value === 'RISK' && !p.risco_evasao && !p.cancelado_15_faltas) return false;

        return true;
    });
});

const clearFilters = () => {
    searchQuery.value = '';
    selectedSchoolId.value = '';
    selectedStatus.value = 'ALL';
};

const getBadgeVariant = (taxa?: number, risco?: boolean) => {
    if (risco) return 'danger';
    if (!taxa) return 'success';
    if (taxa >= 85) return 'success';
    if (taxa >= 75) return 'warning';
    return 'danger';
};
</script>

<template>
    <div class="space-y-4">
        <!-- Barra de Busca e Filtros Reativos -->
        <AttendanceFilterBar
            v-if="passengers.length > 0"
            :search-query="searchQuery"
            :selected-school-id="selectedSchoolId"
            :selected-status="selectedStatus"
            :schools="availableSchools"
            :counts="filterCounts"
            @update:search-query="searchQuery = $event"
            @update:selected-school-id="selectedSchoolId = $event"
            @update:selected-status="selectedStatus = $event"
            @clear-filters="clearFilters"
        />

        <!-- Estado Vazio Geral da Linha -->
        <div v-if="passengers.length === 0" class="rounded-xl border border-slate-200/80 bg-white p-8 dark:border-slate-800 dark:bg-slate-900">
            <EmptyState
                title="Nenhum passageiro encontrado nesta rota"
                description="Selecione outra linha ou verifique se há alunos matriculados."
            />
        </div>

        <!-- Estado Vazio de Filtro -->
        <div v-else-if="filteredPassengers.length === 0" class="rounded-xl border border-slate-200/80 bg-white p-8 dark:border-slate-800 dark:bg-slate-900">
            <EmptyState
                title="Nenhum estudante atende aos filtros atuais"
                description="Tente alterar a pesquisa por nome ou selecionar outra escola."
            />
        </div>

        <!-- Lista Nominal de Chamada dos Passageiros -->
        <div v-else class="space-y-3">
            <div
                v-for="passenger in filteredPassengers"
                :key="passenger.matricula_id"
                class="rounded-xl border p-4 shadow-xs transition dark:bg-slate-900"
                :class="[
                    passenger.presente
                        ? 'border-emerald-200/90 bg-white dark:border-emerald-900/60 dark:bg-slate-900'
                        : 'border-rose-200 bg-rose-50/30 dark:border-rose-900/60 dark:bg-rose-950/20',
                ]"
            >
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <!-- Informações do Estudante -->
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-slate-900 dark:text-white">
                                {{ passenger.aluno_nome }}
                            </span>

                            <!-- Alerta RN-03 -->
                            <BaseBadge
                                v-if="passenger.cancelado_15_faltas"
                                variant="danger"
                            >
                                <AlertTriangle class="mr-1 h-3.5 w-3.5" />
                                15+ Faltas (Evasão RN-03)
                            </BaseBadge>
                            <BaseBadge
                                v-else-if="passenger.risco_evasao"
                                variant="warning"
                            >
                                <AlertTriangle class="mr-1 h-3.5 w-3.5" />
                                {{ passenger.faltas_consecutivas }} faltas cons. (Risco)
                            </BaseBadge>

                            <!-- Badge de Assiduidade Acumulada -->
                            <BaseBadge
                                v-if="passenger.taxa_assiduidade !== undefined"
                                :variant="getBadgeVariant(passenger.taxa_assiduidade, passenger.risco_evasao)"
                            >
                                {{ passenger.taxa_assiduidade }}% assiduidade ({{ passenger.total_presencas ?? 0 }}P / {{ passenger.total_faltas ?? 0 }}F)
                            </BaseBadge>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                            <span class="flex items-center gap-1">
                                <School class="h-3.5 w-3.5 text-indigo-500" />
                                {{ passenger.escola_nome }} ({{ passenger.turno }})
                            </span>
                            <span v-if="passenger.ponto_embarque" class="flex items-center gap-1">
                                <MapPin class="h-3.5 w-3.5 text-slate-400" />
                                Ponto: {{ passenger.ponto_embarque }}
                            </span>
                            <span class="flex items-center gap-1">
                                <Phone class="h-3.5 w-3.5 text-slate-400" />
                                {{ passenger.responsavel_nome }} ({{ passenger.responsavel_telefone }})
                            </span>
                        </div>
                    </div>

                    <!-- Botões Touch para Presença / Falta e Histórico -->
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <!-- Botão Ver Histórico -->
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                            title="Ver histórico detalhado de assiduidade"
                            @click="$emit('view-history', passenger)"
                        >
                            <Eye class="h-3.5 w-3.5 text-indigo-500" />
                            Histórico
                        </button>

                        <!-- Presente -->
                        <button
                            type="button"
                            class="flex items-center gap-1.5 rounded px-4 py-2 text-xs font-bold transition shadow-xs"
                            :class="[
                                passenger.presente
                                    ? 'bg-emerald-600 text-white shadow-emerald-600/20'
                                    : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            ]"
                            @click="$emit('toggle-present', passenger.matricula_id, true)"
                        >
                            <Check class="h-4 w-4" />
                            Presente
                        </button>

                        <!-- Ausente -->
                        <button
                            type="button"
                            class="flex items-center gap-1.5 rounded px-4 py-2 text-xs font-bold transition shadow-xs"
                            :class="[
                                !passenger.presente
                                    ? 'bg-rose-600 text-white shadow-rose-600/20'
                                    : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            ]"
                            @click="$emit('toggle-present', passenger.matricula_id, false)"
                        >
                            <X class="h-4 w-4" />
                            Ausente
                        </button>
                    </div>
                </div>

                <!-- Campo de Justificativa se Ausente -->
                <div v-if="!passenger.presente" class="mt-3 border-t border-rose-100 pt-3 dark:border-rose-950/60">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label class="text-xs font-semibold text-rose-700 dark:text-rose-400 shrink-0">
                            Motivo / Justificativa da Falta:
                        </label>
                        <input
                            :value="passenger.justificativa || ''"
                            type="text"
                            placeholder="Ex: Atestado médico, consulta em Montes Claros, viagem familiar..."
                            class="w-full rounded border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            @input="$emit('update-justificativa', passenger.matricula_id, ($event.target as HTMLInputElement).value)"
                        />
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400 italic">
                        * Faltas justificadas com atestado não são contabilizadas para a regra de cancelamento por evasão (RN-03).
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
