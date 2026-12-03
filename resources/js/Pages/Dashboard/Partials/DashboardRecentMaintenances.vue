<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { RecentMaintenance } from '@/types/dashboard';
import { Wrench } from 'lucide-vue-next';

defineProps<{
    maintenances: RecentMaintenance[];
}>();

const { formatCurrency, formatPlaca } = useFormatters();
</script>

<template>
    <div
        class="rounded-md border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
    >
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
            <div class="flex items-center gap-2">
                <Wrench class="h-5 w-5 text-indigo-600 dark:text-indigo-400" />
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">
                        Últimas Ordens de Manutenção
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Histórico financeiro e oficinas credenciadas (R$ 433k total)
                    </p>
                </div>
            </div>
            <BaseBadge variant="neutral">
                {{ maintenances.length }} Recentes
            </BaseBadge>
        </div>

        <div class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
            <div
                v-for="item in maintenances"
                :key="item.id"
                class="flex items-center justify-between py-3 transition-colors hover:bg-slate-50/50 dark:hover:bg-slate-800/40 px-2 rounded"
            >
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-black uppercase text-indigo-700 dark:text-indigo-300">
                            {{ formatPlaca(item.placa) }}
                        </span>
                        <BaseBadge :variant="item.tipo === 'PREVENTIVA' ? 'info' : 'neutral'">
                            {{ item.tipo }}
                        </BaseBadge>
                    </div>
                    <p class="text-xs font-medium text-slate-800 dark:text-slate-200">
                        {{ item.servico }}
                    </p>
                    <p class="text-[11px] text-slate-400">
                        {{ item.oficina }} • {{ item.data }}
                    </p>
                </div>

                <div class="text-right">
                    <span class="text-sm font-bold text-slate-900 dark:text-white">
                        {{ formatCurrency(item.valor_total) }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
