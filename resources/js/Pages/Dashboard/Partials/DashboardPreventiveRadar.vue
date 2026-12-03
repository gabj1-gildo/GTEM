<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import type { RadarAlert } from '@/types/dashboard';
import { AlertTriangle, Clock, ShieldAlert, Wrench } from 'lucide-vue-next';

defineProps<{
    alerts: RadarAlert[];
}>();
</script>

<template>
    <div
        class="rounded-md border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
    >
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
            <div class="flex items-center gap-2">
                <ShieldAlert class="h-5 w-5 text-rose-500" />
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">
                        Radar Preventivo & Conformidade
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Alertas automatizados de preventivas de óleo (RN-04) e validades de CNH (RN-05)
                    </p>
                </div>
            </div>
            <BaseBadge :variant="alerts.length > 0 ? 'warning' : 'success'" :dot="alerts.length > 0">
                {{ alerts.length }} Pendências
            </BaseBadge>
        </div>

        <div v-if="alerts.length === 0" class="py-8 text-center text-sm text-slate-500">
            Nenhuma inconformidade de óleo ou CNH detectada no momento.
        </div>

        <div v-else class="mt-4 space-y-3">
            <div
                v-for="(alert, index) in alerts"
                :key="index"
                class="flex items-start gap-3 rounded-md border p-3.5 transition-colors"
                :class="[
                    alert.nivel === 'CRITICO'
                        ? 'border-rose-200 bg-rose-50/50 text-rose-900 dark:border-rose-900/50 dark:bg-rose-950/20 dark:text-rose-200'
                        : 'border-amber-200 bg-amber-50/50 text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-200',
                ]"
            >
                <div class="mt-0.5 rounded p-2" :class="alert.nivel === 'CRITICO' ? 'bg-rose-100 text-rose-600 dark:bg-rose-900 dark:text-rose-300' : 'bg-amber-100 text-amber-600 dark:bg-amber-900 dark:text-amber-300'">
                    <Wrench v-if="alert.tipo === 'OLEO'" class="h-4 w-4" />
                    <Clock v-else class="h-4 w-4" />
                </div>

                <div class="flex-1">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider">
                            {{ alert.titulo }}
                        </span>
                        <BaseBadge :variant="alert.nivel === 'CRITICO' ? 'danger' : 'warning'">
                            {{ alert.nivel }}
                        </BaseBadge>
                    </div>
                    <p class="mt-1 text-xs opacity-90">
                        {{ alert.subtitulo }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
