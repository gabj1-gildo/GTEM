<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import type { AttendanceHistoryRecord } from '@/types/attendance';
import {
    AlertTriangle,
    Calendar,
    CheckCircle2,
    FileText,
    Percent,
    Phone,
    School,
    User,
    XCircle,
} from 'lucide-vue-next';
import { computed } from 'vue';

interface StudentInfo {
    aluno_nome: string;
    escola_nome: string;
    linha_nome?: string;
    turno: string;
    responsavel_nome: string;
    responsavel_telefone: string;
    total_presencas?: number;
    total_faltas?: number;
    taxa_assiduidade?: number;
    faltas_consecutivas?: number;
    risco_evasao?: boolean;
    cancelado_15_faltas?: boolean;
    historico?: AttendanceHistoryRecord[];
}

const props = defineProps<{
    show: boolean;
    student: StudentInfo | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const presencas = computed(() => props.student?.total_presencas ?? 0);
const faltas = computed(() => props.student?.total_faltas ?? 0);
const taxaAssiduidade = computed(() => props.student?.taxa_assiduidade ?? 100);
const faltasConsecutivas = computed(() => props.student?.faltas_consecutivas ?? 0);
const historico = computed(() => props.student?.historico ?? []);

const taxaBadgeVariant = computed(() => {
    if (taxaAssiduidade.value >= 85) return 'success';
    if (taxaAssiduidade.value >= 75) return 'warning';
    return 'danger';
});
</script>

<template>
    <BaseModal
        :show="show"
        title="Histórico de Frequência & Assiduidade"
        max-width="2xl"
        @close="$emit('close')"
    >
        <div v-if="student" class="space-y-5">
            <!-- Dados do Estudante -->
            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/50">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <User class="h-4 w-4 text-indigo-500" />
                            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">
                                {{ student.aluno_nome }}
                            </h3>
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                            <span class="flex items-center gap-1">
                                <School class="h-3.5 w-3.5 text-indigo-500" />
                                {{ student.escola_nome }} ({{ student.turno }})
                            </span>
                            <span v-if="student.linha_nome" class="font-medium text-slate-600 dark:text-slate-300">
                                Rota: {{ student.linha_nome }}
                            </span>
                            <span class="flex items-center gap-1">
                                <Phone class="h-3.5 w-3.5 text-slate-400" />
                                {{ student.responsavel_nome }} ({{ student.responsavel_telefone }})
                            </span>
                        </div>
                    </div>

                    <BaseBadge :variant="taxaBadgeVariant">
                        Assiduidade: {{ taxaAssiduidade }}%
                    </BaseBadge>
                </div>
            </div>

            <!-- Alerta RN-03 de Risco se houver -->
            <div
                v-if="student.cancelado_15_faltas"
                class="flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
            >
                <AlertTriangle class="h-4 w-4 shrink-0 text-rose-600" />
                <span>
                    <strong>Vaga Cancelada (RN-03):</strong> Este aluno atingiu 15 faltas consecutivas injustificadas. A vaga foi liberada para a fila de espera.
                </span>
            </div>
            <div
                v-else-if="student.risco_evasao"
                class="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300"
            >
                <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" />
                <span>
                    <strong>Alerta de Risco de Evasão:</strong> O aluno acumula <strong>{{ faltasConsecutivas }} faltas consecutivas</strong>. Ao atingir 15 faltas, a vaga será automaticamente cancelada.
                </span>
            </div>

            <!-- Cards Resumo de Métricas -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg border border-slate-200/80 bg-white p-3 text-center dark:border-slate-800 dark:bg-slate-900">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-400">Presenças</span>
                    <p class="mt-1 text-xl font-bold text-emerald-600 dark:text-emerald-400">
                        {{ presencas }}
                    </p>
                </div>

                <div class="rounded-lg border border-slate-200/80 bg-white p-3 text-center dark:border-slate-800 dark:bg-slate-900">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-400">Faltas Total</span>
                    <p class="mt-1 text-xl font-bold text-rose-600 dark:text-rose-400">
                        {{ faltas }}
                    </p>
                </div>

                <div class="rounded-lg border border-slate-200/80 bg-white p-3 text-center dark:border-slate-800 dark:bg-slate-900">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-400">Faltas Seguidas</span>
                    <p
                        class="mt-1 text-xl font-bold"
                        :class="faltasConsecutivas >= 10 ? 'text-rose-600' : 'text-slate-800 dark:text-slate-200'"
                    >
                        {{ faltasConsecutivas }}
                    </p>
                </div>

                <div class="rounded-lg border border-slate-200/80 bg-white p-3 text-center dark:border-slate-800 dark:bg-slate-900">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-400">Taxa Assiduidade</span>
                    <p class="mt-1 text-xl font-bold text-indigo-600 dark:text-indigo-400">
                        {{ taxaAssiduidade }}%
                    </p>
                </div>
            </div>

            <!-- Tabela de Ocorrências Recentes -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Ocorrências Recentes (Últimos Registros)
                    </h4>
                    <span class="text-[11px] text-slate-400">
                        Total de registros: {{ historico.length }}
                    </span>
                </div>

                <div v-if="historico.length === 0" class="rounded-lg border border-slate-200/80 p-6 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    Nenhum registro de frequência lançado para este aluno até o momento.
                </div>

                <div v-else class="max-h-60 overflow-y-auto rounded-lg border border-slate-200/80 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 sticky top-0 text-[11px] font-semibold uppercase text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            <tr>
                                <th class="px-3 py-2">Data</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2">Justificativa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                            <tr v-for="(rec, idx) in historico" :key="idx" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                <td class="px-3 py-2 font-medium text-slate-700 dark:text-slate-300">
                                    <div class="flex items-center gap-1.5">
                                        <Calendar class="h-3.5 w-3.5 text-slate-400" />
                                        {{ rec.data }}
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span
                                        v-if="rec.presente"
                                        class="inline-flex items-center gap-1 font-semibold text-emerald-600 dark:text-emerald-400"
                                    >
                                        <CheckCircle2 class="h-3.5 w-3.5" />
                                        Presente
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 font-semibold text-rose-600 dark:text-rose-400"
                                    >
                                        <XCircle class="h-3.5 w-3.5" />
                                        Ausente
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-slate-500 dark:text-slate-400">
                                    <span v-if="rec.justificativa" class="italic text-slate-700 dark:text-slate-300">
                                        "{{ rec.justificativa }}"
                                    </span>
                                    <span v-else class="text-slate-400">
                                        Sem justificativa
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end">
                <BaseButton variant="secondary" size="sm" type="button" @click="$emit('close')">
                    Fechar
                </BaseButton>
            </div>
        </template>
    </BaseModal>
</template>
