<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    AttendanceDailyStats,
    AttendanceDriverOption,
    AttendanceLineOption,
    AttendanceSchoolOption,
    AttendanceStudentConsultationItem,
    StudentAttendanceItem,
} from '@/types/attendance';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ClipboardCheck, Search } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

import AttendanceConsultationTab from './Partials/AttendanceConsultationTab.vue';
import AttendanceGate from './Partials/AttendanceGate.vue';
import AttendanceHeader from './Partials/AttendanceHeader.vue';
import AttendanceRosterList from './Partials/AttendanceRosterList.vue';
import AttendanceRuleModal from './Partials/AttendanceRuleModal.vue';
import AttendanceStatsGrid from './Partials/AttendanceStatsGrid.vue';
import StudentAttendanceHistoryModal from './Partials/StudentAttendanceHistoryModal.vue';

const props = defineProps<{
    data: string;
    linha_id: number;
    linhas_opcoes: AttendanceLineOption[];
    motoristas?: AttendanceDriverOption[];
    escolas_todas?: AttendanceSchoolOption[];
    escolas_linha?: AttendanceSchoolOption[];
    iniciada?: boolean;
    passageiros: StudentAttendanceItem[];
    alunos_consulta?: AttendanceStudentConsultationItem[];
    stats: AttendanceDailyStats;
}>();

const page = usePage<any>();
const canRecordAttendance = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente', 'motorista', 'monitor'].includes(role);
});

// Controle de Abas
const activeTab = ref<'CHAMADA' | 'CONSULTA'>(canRecordAttendance.value ? 'CHAMADA' : 'CONSULTA');

const selectedDate = ref(props.data);
const selectedLineId = ref<number | null>(props.linha_id || null);
const localPassengers = ref<StudentAttendanceItem[]>([...props.passageiros]);
const saving = ref(false);
const isRuleModalOpen = ref(false);
const chamadaIniciada = ref<boolean>(props.iniciada || false);
const substitutoNome = ref<string | null>(null);

// Modal de Histórico Individual
const isHistoryModalOpen = ref(false);
const selectedStudentForHistory = ref<StudentAttendanceItem | AttendanceStudentConsultationItem | null>(null);

watch(
    () => props.passageiros,
    (newList) => {
        localPassengers.value = [...newList];
    }
);

watch(
    () => props.iniciada,
    (val) => {
        chamadaIniciada.value = Boolean(val);
    }
);

const onIniciarChamada = (payload: { data: string; linhaId: number; motoristaSubstitutoId: number | null }) => {
    selectedDate.value = payload.data;
    selectedLineId.value = payload.linhaId;

    if (payload.motoristaSubstitutoId && props.motoristas) {
        const sub = props.motoristas.find((m) => m.id === payload.motoristaSubstitutoId);
        substitutoNome.value = sub ? sub.nome : null;
    } else {
        substitutoNome.value = null;
    }

    router.get(
        route('frequencia.index'),
        {
            data: payload.data,
            linha_id: payload.linhaId,
            iniciar: 1,
        },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                chamadaIniciada.value = true;
                activeTab.value = 'CHAMADA';
            },
        }
    );
};

const onVoltarGate = () => {
    chamadaIniciada.value = false;
};

const markAllPresent = () => {
    localPassengers.value.forEach((p) => {
        p.presente = true;
        p.justificativa = null;
    });
};

const onTogglePresent = (matriculaId: number, present: boolean) => {
    const passenger = localPassengers.value.find((p) => p.matricula_id === matriculaId);
    if (passenger) {
        passenger.presente = present;
        if (present) {
            passenger.justificativa = null;
        }
    }
};

const onUpdateJustificativa = (matriculaId: number, val: string) => {
    const passenger = localPassengers.value.find((p) => p.matricula_id === matriculaId);
    if (passenger) {
        passenger.justificativa = val;
    }
};

const onOpenHistoryModal = (student: StudentAttendanceItem | AttendanceStudentConsultationItem) => {
    selectedStudentForHistory.value = student;
    isHistoryModalOpen.value = true;
};

const onSelectLineFromConsultation = (lineId: number) => {
    if (!canRecordAttendance.value) return;
    selectedLineId.value = lineId;
    activeTab.value = 'CHAMADA';
    chamadaIniciada.value = false;
};

const saveAttendance = () => {
    if (!selectedLineId.value) return;

    saving.value = true;
    router.post(
        route('frequencia.store'),
        {
            data: selectedDate.value,
            linha_id: selectedLineId.value,
            presencas: localPassengers.value.map((p) => ({
                matricula_id: p.matricula_id,
                presente: p.presente,
                justificativa: p.justificativa,
            })),
        },
        {
            preserveScroll: true,
            onFinish: () => {
                saving.value = false;
            },
        }
    );
};
</script>

<template>
    <Head title="Controle de Frequência & Chamada Diária" />

    <AuthenticatedLayout>
        <div class="pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- Seletor de Abas Principais: Chamada Diária vs Consulta Geral da Rede -->
                <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800">
                    <button
                        v-if="canRecordAttendance"
                        type="button"
                        class="flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition"
                        :class="[
                            activeTab === 'CHAMADA'
                                ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                                : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200',
                        ]"
                        @click="activeTab = 'CHAMADA'"
                    >
                        <ClipboardCheck class="h-4 w-4" />
                        Chamada Diária da Rota
                    </button>

                    <button
                        type="button"
                        class="flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition"
                        :class="[
                            activeTab === 'CONSULTA'
                                ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                                : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200',
                        ]"
                        @click="activeTab = 'CONSULTA'"
                    >
                        <Search class="h-4 w-4" />
                        Pesquisa & Consulta de Frequência
                    </button>
                </div>

                <!-- ABA 1: Chamada Diária -->
                <div v-if="activeTab === 'CHAMADA'">
                    <!-- Estado 1.1: Gate Preparatório de Seleção -->
                    <AttendanceGate
                        v-if="!chamadaIniciada"
                        :data-chamada="selectedDate"
                        :linha-id="selectedLineId"
                        :linhas="linhas_opcoes"
                        :motoristas="motoristas || []"
                        :escolas="escolas_todas || []"
                        @update:data-chamada="selectedDate = $event"
                        @update:linha-id="selectedLineId = $event"
                        @iniciar="onIniciarChamada"
                        @open-rule-info="isRuleModalOpen = true"
                    />

                    <!-- Estado 1.2: Chamada Iniciada e Lista Nominal de Passageiros -->
                    <div v-else class="space-y-6">
                        <!-- 1. Cabeçalho com Ações e Resumo da Linha/Motorista -->
                        <AttendanceHeader
                            :data-chamada="selectedDate"
                            :linha-id="selectedLineId || 0"
                            :linhas="linhas_opcoes"
                            :substituto-nome="substitutoNome"
                            :saving="saving"
                            @voltar="onVoltarGate"
                            @mark-all-present="markAllPresent"
                            @save="saveAttendance"
                            @open-rule-info="isRuleModalOpen = true"
                        />

                        <!-- 2. Grid de KPIs de Frequência e Alertas -->
                        <AttendanceStatsGrid :stats="stats" />

                        <!-- 3. Lista de Chamada dos Passageiros com Filtros e Assiduidade -->
                        <AttendanceRosterList
                            :passengers="localPassengers"
                            :schools="escolas_linha || []"
                            @toggle-present="onTogglePresent"
                            @update-justificativa="onUpdateJustificativa"
                            @view-history="onOpenHistoryModal"
                        />
                    </div>
                </div>

                <!-- ABA 2: Pesquisa e Consulta Geral de Frequência -->
                <div v-else>
                    <AttendanceConsultationTab
                        :students="alunos_consulta || []"
                        :schools="escolas_todas || []"
                        :lines="linhas_opcoes || []"
                        @view-history="onOpenHistoryModal"
                        @select-line-for-roster="onSelectLineFromConsultation"
                    />
                </div>
            </div>
        </div>

        <!-- Modal 1: Explicativo da Regra dos 15 Dias (RN-03) -->
        <AttendanceRuleModal
            :show="isRuleModalOpen"
            @close="isRuleModalOpen = false"
        />

        <!-- Modal 2: Histórico Detalhado do Estudante Selecionado -->
        <StudentAttendanceHistoryModal
            :show="isHistoryModalOpen"
            :student="selectedStudentForHistory"
            @close="isHistoryModalOpen = false"
        />
    </AuthenticatedLayout>
</template>
