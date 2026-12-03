<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { Student, StudentPagination } from '@/types/student';
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Edit3,
    Eye,
    FileCheck2,
    FileText,
    HeartHandshake,
    MapPin,
    Printer,
    Trash2,
    UploadCloud,
} from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    pagination: StudentPagination;
}>();

defineEmits<{
    (e: 'view-details', student: Student): void;
    (e: 'edit', student: Student): void;
    (e: 'inactivate', student: Student): void;
    (e: 'manage-term', student: Student): void;
}>();

const { formatDate } = useFormatters();
const page = usePage<any>();
const canManageStudents = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});

const calculateAge = (birthDate: string): number => {
    const today = new Date();
    const birth = new Date(birthDate);
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    return age;
};

const getStatusBadge = (status: string) => {
    switch (status) {
        case 'ATIVO':
            return { variant: 'success' as const, label: 'Ativo (Com Vaga)' };
        case 'EM_ESPERA':
            return { variant: 'warning' as const, label: 'Fila de Espera' };
        case 'TRANSFERIDO':
            return { variant: 'neutral' as const, label: 'Transferido' };
        case 'CANCELADO_15_FALTAS':
            return { variant: 'danger' as const, label: 'Cancelado (15 Faltas)' };
        default:
            return { variant: 'neutral' as const, label: status };
    }
};

const downloadTermo = (studentId: number) => {
    window.open(route('alunos.termo-pdf', { aluno: studentId, inline: 1 }), '_blank');
};
</script>

<template>
    <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div v-if="pagination.data.length === 0" class="p-8">
            <EmptyState
                title="Nenhum estudante encontrado"
                description="Tente ajustar os filtros de busca para encontrar o aluno desejado."
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-4">Estudante</th>
                        <th class="px-6 py-4">{{ canManageStudents ? 'Responsável Legal' : 'Contato de Emergência' }}</th>
                        <th class="px-6 py-4">Linha & Rota</th>
                        <th class="px-6 py-4">Escola / Turno</th>
                        <th class="px-6 py-4">Frequência (RN-03)</th>
                        <th class="px-6 py-4">Situação</th>
                        <th v-if="canManageStudents" class="px-6 py-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr
                        v-for="student in pagination.data"
                        :key="student.id"
                        class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                    >
                        <!-- Estudante -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-slate-900 dark:text-white">
                                    {{ student.nome }}
                                </span>
                                <span
                                    v-if="canManageStudents && student.matricula_ativa?.identificador_matricula"
                                    class="rounded bg-sky-50 px-1.5 py-0.5 font-mono text-[10px] font-bold text-sky-700 border border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800"
                                >
                                    {{ student.matricula_ativa.identificador_matricula }}
                                </span>
                                <span
                                    v-if="!canManageStudents && student.necessidades_especiais"
                                    class="inline-flex items-center rounded-sm bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-400"
                                >
                                    <HeartHandshake class="mr-1 h-3 w-3" /> PCD
                                </span>
                            </div>
                            <div v-if="canManageStudents && student.data_nascimento" class="flex items-center gap-2 text-xs text-slate-400">
                                <span>{{ calculateAge(student.data_nascimento) }} anos ({{ formatDate(student.data_nascimento) }})</span>
                                <span v-if="student.necessidades_especiais" class="inline-flex items-center rounded-sm bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-400">
                                    <HeartHandshake class="mr-1 h-3 w-3" /> PCD
                                </span>
                            </div>
                        </td>

                        <!-- Responsável -->
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800 dark:text-slate-200">
                                {{ student.responsavel?.nome }}
                            </div>
                            <div class="text-xs text-slate-400">
                                Tel: {{ student.responsavel?.telefone_principal }}
                                <span v-if="student.responsavel?.bairro_comunidade" class="block text-[11px] text-slate-500">
                                    Comunidade: {{ student.responsavel.bairro_comunidade }}
                                </span>
                            </div>
                        </td>

                        <!-- Linha de Transporte -->
                        <td class="px-6 py-4">
                            <div v-if="student.matricula_ativa?.linha" class="flex items-center gap-1.5">
                                <MapPin class="h-3.5 w-3.5 text-indigo-500 shrink-0" />
                                <span class="font-medium text-slate-800 dark:text-slate-200">
                                    {{ student.matricula_ativa.linha.nome }}
                                </span>
                            </div>
                            <span v-else class="text-xs text-amber-600 font-medium dark:text-amber-400">
                                Sem linha ativa
                            </span>
                            <div v-if="student.matricula_ativa?.ponto_embarque" class="text-[11px] text-slate-400">
                                Ponto: {{ student.matricula_ativa.ponto_embarque }}
                            </div>
                        </td>

                        <!-- Escola & Turno -->
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800 dark:text-slate-200">
                                {{ student.matricula_ativa?.escola?.nome || 'Escola não atribuída' }}
                            </div>
                            <div class="text-xs text-slate-400">
                                Turno: <span class="font-semibold text-slate-600 dark:text-slate-300">{{ student.matricula_ativa?.turno || 'MANHÃ' }}</span>
                                <span v-if="student.matricula_ativa?.serie"> • {{ student.matricula_ativa.serie }}</span>
                            </div>
                        </td>

                        <!-- Radar de Faltas (RN-03) -->
                        <td class="px-6 py-4">
                            <div v-if="(student.matricula_ativa?.faltas_consecutivas ?? 0) >= 15">
                                <BaseBadge variant="danger">
                                    <AlertTriangle class="mr-1 h-3.5 w-3.5" />
                                    15+ Faltas (Evasão)
                                </BaseBadge>
                            </div>
                            <div v-else-if="(student.matricula_ativa?.faltas_consecutivas ?? 0) >= 10">
                                <BaseBadge variant="warning">
                                    <AlertTriangle class="mr-1 h-3.5 w-3.5" />
                                    {{ student.matricula_ativa?.faltas_consecutivas }} faltas (Risco)
                                </BaseBadge>
                            </div>
                            <div v-else>
                                <span class="inline-flex items-center text-xs text-emerald-600 font-medium dark:text-emerald-400">
                                    <CheckCircle2 class="mr-1 h-3.5 w-3.5" /> Frequência Regular
                                </span>
                            </div>
                        </td>

                        <!-- Situação / Status & Termo -->
                        <td class="px-6 py-4">
                            <div class="flex flex-col items-start gap-1">
                                <BaseBadge :variant="getStatusBadge(student.status).variant">
                                    {{ getStatusBadge(student.status).label }}
                                </BaseBadge>

                                <button
                                    v-if="canManageStudents && student.matricula_ativa"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[11px] font-semibold transition"
                                    :class="[
                                        student.matricula_ativa.termo_assinado_path
                                            ? 'bg-teal-50 text-teal-700 hover:bg-teal-100 dark:bg-teal-950/50 dark:text-teal-300'
                                            : 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300',
                                    ]"
                                    @click="$emit('manage-term', student)"
                                >
                                    <FileCheck2 v-if="student.matricula_ativa.termo_assinado_path" class="h-3 w-3" />
                                    <Clock v-else class="h-3 w-3" />
                                    <span>{{ student.matricula_ativa.termo_assinado_path ? 'Termo Assinado' : 'Assinatura Pendente' }}</span>
                                </button>
                            </div>
                        </td>

                        <!-- Ações (Exclusivo Secretaria SEMED) -->
                        <td v-if="canManageStudents" class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button
                                    title="Imprimir / Baixar Termo Oficial (2 Páginas)"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-teal-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-teal-400"
                                    @click="downloadTermo(student.id)"
                                >
                                    <Printer class="h-4 w-4" />
                                </button>
                                <button
                                    :title="student.matricula_ativa?.termo_assinado_path ? 'Ver Termo Assinado' : 'Anexar Termo Assinado (Digitalizado ou GOV.BR)'"
                                    class="rounded p-1.5 transition"
                                    :class="[
                                        student.matricula_ativa?.termo_assinado_path
                                            ? 'text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-slate-800'
                                            : 'text-amber-600 hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-slate-800',
                                    ]"
                                    @click="$emit('manage-term', student)"
                                >
                                    <FileCheck2 v-if="student.matricula_ativa?.termo_assinado_path" class="h-4 w-4" />
                                    <UploadCloud v-else class="h-4 w-4" />
                                </button>
                                <button
                                    title="Visualizar Prontuário & Irmãos"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400"
                                    @click="$emit('view-details', student)"
                                >
                                    <Eye class="h-4 w-4" />
                                </button>
                                <button
                                    title="Editar Dados do Estudante"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-amber-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-amber-400"
                                    @click="$emit('edit', student)"
                                >
                                    <Edit3 class="h-4 w-4" />
                                </button>
                                <button
                                    title="Inativar Matrícula"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-rose-400"
                                    @click="$emit('inactivate', student)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <div
            v-if="pagination.links && pagination.links.length > 3"
            class="flex items-center justify-between border-t border-slate-200 px-6 py-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400"
        >
            <div>
                Exibindo <span class="font-medium text-slate-700 dark:text-slate-200">{{ pagination.data.length }}</span> de <span class="font-medium text-slate-700 dark:text-slate-200">{{ pagination.total }}</span> estudantes
            </div>

            <div class="flex gap-1">
                <template v-for="(link, i) in pagination.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        preserve-state
                        class="rounded-md px-3 py-1.5 font-medium transition"
                        :class="[
                            link.active
                                ? 'bg-indigo-600 text-white shadow-xs'
                                : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700',
                        ]"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="rounded-md px-3 py-1.5 font-medium text-slate-400 dark:text-slate-600"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>
    </div>
</template>
