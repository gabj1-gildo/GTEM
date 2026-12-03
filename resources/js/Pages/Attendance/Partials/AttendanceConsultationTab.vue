<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type {
    AttendanceLineOption,
    AttendanceSchoolOption,
    AttendanceStudentConsultationItem,
} from '@/types/attendance';
import {
    AlertTriangle,
    Bus,
    Calendar,
    Eye,
    Filter,
    GraduationCap,
    Play,
    School,
    Search,
    UserCheck,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    students: AttendanceStudentConsultationItem[];
    schools: AttendanceSchoolOption[];
    lines: AttendanceLineOption[];
}>();

const emit = defineEmits<{
    (e: 'view-history', student: AttendanceStudentConsultationItem): void;
    (e: 'select-line-for-roster', lineId: number): void;
}>();

const searchQuery = ref('');
const selectedSchoolId = ref('');
const selectedLineId = ref('');
const selectedAssiduityFilter = ref<'ALL' | 'CRITICAL' | 'WARNING' | 'EXCELLENT'>('ALL');

const filteredStudents = computed(() => {
    return props.students.filter((st) => {
        // Filtro por nome
        if (searchQuery.value.trim()) {
            const query = searchQuery.value.toLowerCase();
            const matchName = st.aluno_nome.toLowerCase().includes(query);
            const matchResp = st.responsavel_nome.toLowerCase().includes(query);
            if (!matchName && !matchResp) return false;
        }

        // Filtro por Escola
        if (selectedSchoolId.value && String(st.escola_id) !== selectedSchoolId.value) {
            return false;
        }

        // Filtro por Linha
        if (selectedLineId.value && String(st.linha_id) !== selectedLineId.value) {
            return false;
        }

        // Filtro por Taxa de Assiduidade
        if (selectedAssiduityFilter.value === 'CRITICAL') {
            // Menos de 75% ou risco evasão
            return st.taxa_assiduidade < 75 || st.risco_evasao || st.cancelado_15_faltas;
        }
        if (selectedAssiduityFilter.value === 'WARNING') {
            return st.taxa_assiduidade >= 75 && st.taxa_assiduidade < 85;
        }
        if (selectedAssiduityFilter.value === 'EXCELLENT') {
            return st.taxa_assiduidade >= 95;
        }

        return true;
    });
});

const clearFilters = () => {
    searchQuery.value = '';
    selectedSchoolId.value = '';
    selectedLineId.value = '';
    selectedAssiduityFilter.value = 'ALL';
};

const getBadgeVariant = (taxa: number, risco: boolean) => {
    if (risco) return 'danger';
    if (taxa >= 85) return 'success';
    if (taxa >= 75) return 'warning';
    return 'danger';
};
</script>

<template>
    <div class="space-y-4">
        <!-- Barra de Filtros de Pesquisa -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <Search class="h-5 w-5 text-indigo-500" />
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Pesquisa Geral de Frequência dos Alunos
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Consulte assiduidade, presenças e faltas por aluno, linha de transporte ou escola.
                        </p>
                    </div>
                </div>

                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Total cadastrado: <strong>{{ students.length }}</strong> alunos
                </div>
            </div>

            <!-- Campos de Busca -->
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <!-- 1. Pesquisa por Aluno -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Aluno / Responsável
                    </label>
                    <div class="relative mt-1">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Digitar nome do estudante..."
                            class="w-full rounded-md border border-slate-200 bg-white py-2 pr-8 pl-8 text-xs text-slate-800 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <Search class="pointer-events-none absolute inset-y-0 left-2.5 my-auto h-3.5 w-3.5 text-slate-400" />
                        <button
                            v-if="searchQuery"
                            type="button"
                            class="absolute inset-y-0 right-2 flex items-center text-slate-400 hover:text-slate-600"
                            @click="searchQuery = ''"
                        >
                            <X class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <!-- 2. Pesquisa / Filtro por Escola -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Escola Específica
                    </label>
                    <div class="relative mt-1">
                        <select
                            v-model="selectedSchoolId"
                            class="w-full rounded-md border border-slate-200 bg-white py-2 pl-8 text-xs text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">Todas as Escolas da Rede</option>
                            <option v-for="sch in schools" :key="sch.id" :value="String(sch.id)">
                                {{ sch.nome }}
                            </option>
                        </select>
                        <School class="pointer-events-none absolute inset-y-0 left-2.5 my-auto h-3.5 w-3.5 text-indigo-500" />
                    </div>
                </div>

                <!-- 3. Pesquisa / Filtro por Linha -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Linha / Rota de Transporte
                    </label>
                    <div class="relative mt-1">
                        <select
                            v-model="selectedLineId"
                            class="w-full rounded-md border border-slate-200 bg-white py-2 pl-8 text-xs text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">Todas as Linhas de Transporte</option>
                            <option v-for="lin in lines" :key="lin.id" :value="String(lin.id)">
                                {{ lin.nome }} ({{ lin.turno || 'Geral' }})
                            </option>
                        </select>
                        <Bus class="pointer-events-none absolute inset-y-0 left-2.5 my-auto h-3.5 w-3.5 text-slate-400" />
                    </div>
                </div>
            </div>

            <!-- Filtros Rápidos de Assiduidade -->
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="mr-1 text-[11px] font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-400">
                        Faixa de Assiduidade:
                    </span>

                    <button
                        type="button"
                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition"
                        :class="[
                            selectedAssiduityFilter === 'ALL'
                                ? 'bg-slate-800 text-white dark:bg-slate-200 dark:text-slate-900'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300',
                        ]"
                        @click="selectedAssiduityFilter = 'ALL'"
                    >
                        Todos
                    </button>

                    <button
                        type="button"
                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition"
                        :class="[
                            selectedAssiduityFilter === 'CRITICAL'
                                ? 'bg-rose-600 text-white'
                                : 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300',
                        ]"
                        @click="selectedAssiduityFilter = 'CRITICAL'"
                    >
                        Risco / Faltosos (&lt; 75%)
                    </button>

                    <button
                        type="button"
                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition"
                        :class="[
                            selectedAssiduityFilter === 'WARNING'
                                ? 'bg-amber-600 text-white'
                                : 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300',
                        ]"
                        @click="selectedAssiduityFilter = 'WARNING'"
                    >
                        Atenção (75% a 85%)
                    </button>

                    <button
                        type="button"
                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition"
                        :class="[
                            selectedAssiduityFilter === 'EXCELLENT'
                                ? 'bg-emerald-600 text-white'
                                : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300',
                        ]"
                        @click="selectedAssiduityFilter = 'EXCELLENT'"
                    >
                        Assíduo (95%+)
                    </button>
                </div>

                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span>Mostrando <strong>{{ filteredStudents.length }}</strong> estudantes</span>
                    <button
                        v-if="searchQuery || selectedSchoolId || selectedLineId || selectedAssiduityFilter !== 'ALL'"
                        type="button"
                        class="font-medium text-indigo-600 hover:underline dark:text-indigo-400"
                        @click="clearFilters"
                    >
                        Limpar filtros
                    </button>
                </div>
            </div>
        </div>

        <!-- Resultados da Consulta -->
        <div v-if="filteredStudents.length === 0" class="rounded-xl border border-slate-200/80 bg-white p-8 dark:border-slate-800 dark:bg-slate-900">
            <EmptyState
                title="Nenhum estudante encontrado com os filtros selecionados"
                description="Tente alterar os termos de busca, escola ou rota selecionada."
            />
        </div>

        <div v-else class="space-y-2.5">
            <div
                v-for="st in filteredStudents"
                :key="st.matricula_id"
                class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs transition hover:border-indigo-200 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-900"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <!-- Info do Aluno -->
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900 dark:text-slate-100">
                                {{ st.aluno_nome }}
                            </span>

                            <BaseBadge
                                v-if="st.cancelado_15_faltas"
                                variant="danger"
                            >
                                <AlertTriangle class="mr-1 h-3.5 w-3.5" />
                                15+ Faltas (Cancelado)
                            </BaseBadge>
                            <BaseBadge
                                v-else-if="st.risco_evasao"
                                variant="warning"
                            >
                                <AlertTriangle class="mr-1 h-3.5 w-3.5" />
                                {{ st.faltas_consecutivas }} faltas cons. (Risco)
                            </BaseBadge>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                            <span class="flex items-center gap-1">
                                <School class="h-3.5 w-3.5 text-indigo-500" />
                                {{ st.escola_nome }} ({{ st.turno }})
                            </span>
                            <span class="flex items-center gap-1 font-medium text-slate-700 dark:text-slate-300">
                                <Bus class="h-3.5 w-3.5 text-slate-400" />
                                Linha: {{ st.linha_nome }}
                            </span>
                            <span v-if="st.ponto_embarque" class="text-slate-400">
                                Embarque: {{ st.ponto_embarque }}
                            </span>
                        </div>
                    </div>

                    <!-- Métricas de Assiduidade e Ações -->
                    <div class="flex flex-wrap items-center gap-3">
                        <!-- Assiduidade -->
                        <div class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-1.5 dark:bg-slate-800/60">
                            <div class="text-right text-xs">
                                <p class="text-[11px] font-medium text-slate-400">Assiduidade</p>
                                <p class="font-bold text-slate-800 dark:text-slate-200">
                                    {{ st.total_presencas }}P / {{ st.total_faltas }}F
                                </p>
                            </div>
                            <BaseBadge :variant="getBadgeVariant(st.taxa_assiduidade, st.risco_evasao)">
                                {{ st.taxa_assiduidade }}%
                            </BaseBadge>
                        </div>

                        <!-- Botão Ver Histórico -->
                        <BaseButton
                            variant="outline"
                            size="sm"
                            type="button"
                            @click="$emit('view-history', st)"
                        >
                            <Eye class="mr-1.5 h-3.5 w-3.5 text-indigo-500" />
                            Histórico
                        </BaseButton>

                        <!-- Botão Ir para Linha -->
                        <BaseButton
                            variant="secondary"
                            size="sm"
                            type="button"
                            title="Ir para a chamada desta linha"
                            @click="$emit('select-line-for-roster', st.linha_id)"
                        >
                            <Play class="mr-1 h-3.5 w-3.5" />
                            Chamada
                        </BaseButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
