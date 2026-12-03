<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type {
    AnoLetivoOption,
    BairroOption,
    EscolaOption,
    LinhaOption,
    Student,
    StudentFilters,
    StudentPagination,
    StudentStats,
    TermoEmitidoPayload,
} from '@/types/student';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

import StudentDetailModal from './Partials/StudentDetailModal.vue';
import StudentFilterBar from './Partials/StudentFilterBar.vue';
import StudentFormModal from './Partials/StudentFormModal.vue';
import StudentHeader from './Partials/StudentHeader.vue';
import StudentInactivateModal from './Partials/StudentInactivateModal.vue';
import StudentSignedTermModal from './Partials/StudentSignedTermModal.vue';
import StudentStatsGrid from './Partials/StudentStatsGrid.vue';
import StudentTable from './Partials/StudentTable.vue';
import StudentTermIssuedModal from './Partials/StudentTermIssuedModal.vue';

const props = defineProps<{
    students: StudentPagination;
    stats: StudentStats;
    filters: StudentFilters;
    options: {
        linhas: LinhaOption[];
        escolas: EscolaOption[];
        anos_letivos: AnoLetivoOption[];
        bairros?: BairroOption[];
    };
}>();

const currentFilters = ref<StudentFilters>({ ...props.filters });

watch(
    () => props.filters,
    (newFilters) => {
        currentFilters.value = { ...newFilters };
    },
    { deep: true }
);

const applyFilters = () => {
    router.get(route('alunos.index'), currentFilters.value as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    currentFilters.value = {};
    applyFilters();
};

const isFormOpen = ref(false);
const editingStudent = ref<Student | null>(null);

const isDetailOpen = ref(false);
const selectedStudentId = ref<number | null>(null);

const isInactivateOpen = ref(false);
const studentToInactivate = ref<Student | null>(null);

const isTermIssuedOpen = ref(false);
const termoEmitidoData = ref<TermoEmitidoPayload | null>(null);

const isSignedTermOpen = ref(false);
const studentForSignedTerm = ref<Student | null>(null);

const page = usePage<any>();
const canManageStudents = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});

watch(
    () => page.props.flash?.termo_emitido,
    (newTermo: TermoEmitidoPayload | null | undefined) => {
        if (canManageStudents.value && newTermo && newTermo.aluno_id) {
            termoEmitidoData.value = newTermo;
            isTermIssuedOpen.value = true;
        }
    },
    { immediate: true }
);

const openCreate = () => {
    if (!canManageStudents.value) return;
    editingStudent.value = null;
    isFormOpen.value = true;
};

const openEdit = (student: Student) => {
    if (!canManageStudents.value) return;
    editingStudent.value = student;
    isFormOpen.value = true;
};

const openDetails = (student: Student) => {
    if (!canManageStudents.value) return;
    selectedStudentId.value = student.id;
    isDetailOpen.value = true;
};

const openInactivate = (student: Student) => {
    if (!canManageStudents.value) return;
    studentToInactivate.value = student;
    isInactivateOpen.value = true;
};

const openManageTerm = (student: Student) => {
    if (!canManageStudents.value) return;
    studentForSignedTerm.value = student;
    isSignedTermOpen.value = true;
};

const openUploadFromIssued = (termo: TermoEmitidoPayload) => {
    isTermIssuedOpen.value = false;
    const found = props.students.data.find((s) => s.id === termo.aluno_id);
    if (found) {
        openManageTerm(found);
    } else {
        openManageTerm({
            id: termo.aluno_id,
            responsavel_id: 0,
            nome: termo.aluno_nome,
            cpf: null,
            data_nascimento: '',
            matricula_escolar: null,
            cor_raca: null,
            necessidades_especiais: false,
            detalhes_medicos: null,
            status: 'ATIVO',
            responsavel: {
                id: 0,
                nome: termo.responsavel_nome,
                cpf: null,
                telefone_principal: '',
                endereco_residencial: '',
                bairro_comunidade: '',
                zona: 'RURAL',
                codigo_acesso: termo.codigo_acesso,
            },
            matricula_ativa: {
                id: termo.matricula_id,
                aluno_id: termo.aluno_id,
                linha_id: 0,
                escola_id: 0,
                ano_letivo: termo.ano_letivo,
                numero_termo_anual: termo.numero_termo_anual,
                turno: 'MANHA',
                serie: null,
                ponto_embarque: null,
                status_vaga: 'ATIVA',
                data_inicio: '',
            },
        });
    }
};

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    if (params.get('action') === 'create') {
        openCreate();
    }
});
</script>

<template>
    <Head title="Estudantes e Matrículas de Transporte" />

    <AuthenticatedLayout>
        <div class="pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- 1. Cabeçalho com Ação -->
                <StudentHeader @open-create="openCreate" />

                <!-- 2. Grid de KPIs de Estudantes e Vagas -->
                <StudentStatsGrid :stats="stats" />

                <!-- 3. Barra de Busca e Filtros Multi-critério -->
                <StudentFilterBar
                    v-model:filters="currentFilters"
                    :linhas="options.linhas"
                    :escolas="options.escolas"
                    :anos-letivos="options.anos_letivos"
                    @apply="applyFilters"
                    @reset="resetFilters"
                />

                <!-- 4. Tabela de Alunos e Rotas -->
                <StudentTable
                    :pagination="students"
                    @view-details="openDetails"
                    @edit="openEdit"
                    @inactivate="openInactivate"
                    @manage-term="openManageTerm"
                />
            </div>
        </div>

        <template v-if="canManageStudents">
            <!-- 5. Modal de Cadastro e Matrícula -->
            <StudentFormModal
                :show="isFormOpen"
                :student="editingStudent"
                :linhas="options.linhas"
                :escolas="options.escolas"
                :bairros="options.bairros || []"
                @close="isFormOpen = false"
                @saved="applyFilters"
                @inactivate="(s) => { isFormOpen = false; openInactivate(s); }"
            />

            <!-- 6. Modal de Prontuário, Irmãos e Termo -->
            <StudentDetailModal
                :show="isDetailOpen"
                :student-id="selectedStudentId"
                @close="isDetailOpen = false"
                @manage-term="(s) => { isDetailOpen = false; openManageTerm(s); }"
            />

            <!-- 7. Modal de Inativação / Cancelamento de Matrícula (RN-01 e RN-02) -->
            <StudentInactivateModal
                :show="isInactivateOpen"
                :student="studentToInactivate"
                @close="isInactivateOpen = false"
                @saved="applyFilters"
            />

            <!-- 8. Modal de Emissão Imediata Pós-Matrícula (Impressão / Download / GOV.BR) -->
            <StudentTermIssuedModal
                :show="isTermIssuedOpen"
                :termo="termoEmitidoData"
                @close="isTermIssuedOpen = false"
                @open-upload="openUploadFromIssued"
            />

            <!-- 9. Modal de Upload e Conferência do Termo Assinado -->
            <StudentSignedTermModal
                :show="isSignedTermOpen"
                :student="studentForSignedTerm"
                @close="isSignedTermOpen = false"
                @uploaded="applyFilters"
            />
        </template>
    </AuthenticatedLayout>
</template>
