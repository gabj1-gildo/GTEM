<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { RadarAlertItem } from '@/types/driver';
import { AlertCircle, Calendar, ShieldAlert } from 'lucide-vue-next';

defineProps<{
    alerts: RadarAlertItem[];
}>();

defineEmits<{
    (e: 'select-driver', driverId: number): void;
}>();

const { formatDate } = useFormatters();
</script>

<template>
    <div v-if="alerts.length > 0" class="rounded-md border border-amber-200/80 bg-amber-50/60 p-4 dark:border-amber-900/40 dark:bg-amber-950/20">
        <div class="mb-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <Calendar class="h-5 w-5 text-amber-600 dark:text-amber-400" />
                <h3 class="font-semibold text-slate-900 dark:text-slate-100">
                    Radar Preventivo de CNH & Cursos DETRAN (RN-05)
                </h3>
            </div>
            <span class="text-xs font-medium text-amber-700 dark:text-amber-400">
                Acompanhamento de prazos de 30 e 60 dias
            </span>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="item in alerts"
                :key="item.id"
                class="flex flex-col justify-between rounded-md border border-amber-200 bg-white p-3 shadow-xs dark:border-amber-900/60 dark:bg-slate-900"
            >
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-bold text-slate-900 dark:text-slate-100">
                            {{ item.nome }}
                        </span>
                        <BaseBadge
                            :variant="item.alerta_principal?.severidade || (item.status_cnh === 'VENCIDA' ? 'danger' : 'warning')"
                        >
                            {{ item.alerta_principal?.texto || (item.status_cnh === 'VENCIDA' ? 'CNH Vencida' : `Vence em ${item.dias_cnh}d`) }}
                        </BaseBadge>
                    </div>

                    <div class="mt-2 space-y-1 text-xs">
                        <p class="text-slate-600 dark:text-slate-300">
                            CNH Cat. <span class="font-bold text-slate-800 dark:text-slate-100">{{ item.categoria_cnh }}</span> •
                            Validade: {{ formatDate(item.validade_cnh) }}
                            <span v-if="item.status_cnh === 'VENCIDA'" class="font-bold text-rose-600 dark:text-rose-400">
                                (Vencida há {{ Math.abs(item.dias_cnh) }}d)
                            </span>
                            <span v-else-if="item.status_cnh === 'CRITICO' || item.status_cnh === 'ALERTA'" class="font-semibold text-amber-600 dark:text-amber-400">
                                (Vence em {{ item.dias_cnh }}d)
                            </span>
                            <span v-else class="font-medium text-emerald-600 dark:text-emerald-400">
                                (Regular)
                            </span>
                        </p>

                        <div class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                            <ShieldAlert class="h-3.5 w-3.5 shrink-0" :class="item.status_curso === 'VENCIDO' ? 'text-rose-500' : 'text-amber-500'" />
                            <span>
                                Curso Escolar:
                                <strong v-if="item.status_curso === 'VENCIDO'" class="text-rose-600 dark:text-rose-400">
                                    Vencido ({{ item.curso_escolar }})
                                </strong>
                                <strong v-else-if="item.status_curso === 'PENDENTE'" class="text-amber-600 dark:text-amber-400">
                                    Não Informado / Pendente
                                </strong>
                                <strong v-else-if="item.status_curso === 'CRITICO' || item.status_curso === 'ALERTA'" class="text-amber-600 dark:text-amber-400">
                                    Vence em {{ item.dias_curso }}d ({{ item.curso_escolar }})
                                </strong>
                                <strong v-else class="text-slate-700 dark:text-slate-200">
                                    Válido até {{ item.curso_escolar }}
                                </strong>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-end border-t border-slate-100 pt-2 dark:border-slate-800">
                    <button
                        type="button"
                        class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400"
                        @click="$emit('select-driver', item.id)"
                    >
                        Ver cadastro completo →
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
