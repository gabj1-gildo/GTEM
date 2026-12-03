<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import type { AttendanceSchoolOption } from '@/types/attendance';
import {
    AlertTriangle,
    Check,
    Filter,
    School,
    Search,
    Users,
    X,
} from 'lucide-vue-next';

defineProps<{
    searchQuery: string;
    selectedSchoolId: string;
    selectedStatus: 'ALL' | 'PRESENT' | 'ABSENT' | 'RISK';
    schools: AttendanceSchoolOption[];
    counts: {
        total: number;
        presentes: number;
        ausentes: number;
        risco: number;
        filtrados: number;
    };
}>();

defineEmits<{
    (e: 'update:searchQuery', val: string): void;
    (e: 'update:selectedSchoolId', val: string): void;
    (e: 'update:selectedStatus', val: 'ALL' | 'PRESENT' | 'ABSENT' | 'RISK'): void;
    (e: 'clear-filters'): void;
}>();
</script>

<template>
    <div class="space-y-3 rounded-lg border border-slate-200/80 bg-white p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <!-- Linha 1: Campo de Busca e Filtro de Escola -->
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
            <!-- Input de Busca por Aluno -->
            <div class="relative sm:col-span-7">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <Search class="h-4 w-4" />
                </div>
                <input
                    :value="searchQuery"
                    type="text"
                    placeholder="Pesquisar aluno por nome..."
                    class="w-full rounded-md border border-slate-200 bg-white py-2 pr-8 pl-9 text-xs text-slate-800 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    @input="$emit('update:searchQuery', ($event.target as HTMLInputElement).value)"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                    @click="$emit('update:searchQuery', '')"
                >
                    <X class="h-3.5 w-3.5" />
                </button>
            </div>

            <!-- Filtro por Escola Atendida -->
            <div class="sm:col-span-5">
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <School class="h-4 w-4 text-indigo-500" />
                    </div>
                    <select
                        :value="selectedSchoolId"
                        class="w-full rounded-md border border-slate-200 bg-white py-2 pr-8 pl-9 text-xs text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        @change="$emit('update:selectedSchoolId', ($event.target as HTMLSelectElement).value)"
                    >
                        <option value="">Todas as Escolas desta Linha</option>
                        <option v-for="school in schools" :key="school.id" :value="String(school.id)">
                            {{ school.nome }}
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Linha 2: Chips de Filtro por Status e Contador -->
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="mr-1 text-[11px] font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-400">
                    Status:
                </span>

                <!-- Todos -->
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold transition"
                    :class="[
                        selectedStatus === 'ALL'
                            ? 'bg-slate-800 text-white dark:bg-slate-200 dark:text-slate-900'
                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300',
                    ]"
                    @click="$emit('update:selectedStatus', 'ALL')"
                >
                    <Users class="h-3 w-3" />
                    Todos ({{ counts.total }})
                </button>

                <!-- Presentes -->
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold transition"
                    :class="[
                        selectedStatus === 'PRESENT'
                            ? 'bg-emerald-600 text-white'
                            : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300',
                    ]"
                    @click="$emit('update:selectedStatus', 'PRESENT')"
                >
                    <Check class="h-3 w-3" />
                    Presentes ({{ counts.presentes }})
                </button>

                <!-- Ausentes -->
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold transition"
                    :class="[
                        selectedStatus === 'ABSENT'
                            ? 'bg-rose-600 text-white'
                            : 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300',
                    ]"
                    @click="$emit('update:selectedStatus', 'ABSENT')"
                >
                    <X class="h-3 w-3" />
                    Ausentes ({{ counts.ausentes }})
                </button>

                <!-- Risco RN-03 -->
                <button
                    v-if="counts.risco > 0"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold transition"
                    :class="[
                        selectedStatus === 'RISK'
                            ? 'bg-amber-600 text-white'
                            : 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300',
                    ]"
                    @click="$emit('update:selectedStatus', 'RISK')"
                >
                    <AlertTriangle class="h-3 w-3" />
                    Risco RN-03 ({{ counts.risco }})
                </button>
            </div>

            <!-- Contador de Alunos Filtrados -->
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span>
                    Exibindo <strong>{{ counts.filtrados }}</strong> de <strong>{{ counts.total }}</strong> alunos
                </span>
                <button
                    v-if="searchQuery || selectedSchoolId || selectedStatus !== 'ALL'"
                    type="button"
                    class="font-medium text-indigo-600 hover:underline dark:text-indigo-400"
                    @click="$emit('clear-filters')"
                >
                    Limpar filtros
                </button>
            </div>
        </div>
    </div>
</template>
