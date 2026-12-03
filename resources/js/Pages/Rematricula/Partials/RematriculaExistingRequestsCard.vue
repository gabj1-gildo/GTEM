<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import type { RematriculaExistingRequestSummary } from '@/types/rematricula';
import { Clock, Download, ExternalLink, FileCheck2 } from 'lucide-vue-next';

defineProps<{
    requests: RematriculaExistingRequestSummary[];
}>();

defineEmits<{
    (e: 'track', protocolo: string): void;
}>();

const getStatusVariant = (status: string) => {
    switch (status) {
        case 'HOMOLOGADO':
            return 'success' as const;
        case 'RECUSADO':
            return 'danger' as const;
        default:
            return 'warning' as const;
    }
};
</script>

<template>
    <div class="rounded-xl border border-indigo-200/90 bg-indigo-50/40 p-4 sm:p-5 shadow-xs dark:border-indigo-900/50 dark:bg-indigo-950/20 space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-indigo-200/60 dark:border-indigo-900/40 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-2xs">
                    <FileCheck2 class="h-4 w-4" />
                </div>
                <div>
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white leading-tight">
                        Solicitações Já Registradas desta Família
                    </h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Consulte o andamento ou emita o Termo PDF das solicitações anteriores antes de enviar um novo pedido.
                    </p>
                </div>
            </div>
        </div>

        <div class="space-y-2.5">
            <div
                v-for="sol in requests"
                :key="sol.id"
                class="rounded-lg border border-slate-200/90 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900 flex flex-col gap-3"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                            Protocolo: {{ sol.protocolo }}
                        </span>
                        <span class="inline-flex items-center gap-1 text-xs text-slate-500 dark:text-slate-400">
                            <Clock class="h-3.5 w-3.5" />
                            Enviado em {{ sol.data_envio }} • Ano Letivo {{ sol.ano_letivo_alvo }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <BaseBadge :variant="getStatusVariant(sol.status)">
                            {{ sol.status_label }}
                        </BaseBadge>

                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300 dark:hover:bg-indigo-900/50 transition cursor-pointer"
                            @click="$emit('track', sol.protocolo)"
                        >
                            <span>Acompanhar Detalhes</span>
                            <ExternalLink class="h-3 w-3" />
                        </button>
                    </div>
                </div>

                <!-- Dependentes incluídos nesta solicitação -->
                <div v-if="sol.itens && sol.itens.length > 0" class="flex flex-wrap gap-2 pt-1 border-t border-slate-100 dark:border-slate-800/80">
                    <div
                        v-for="item in sol.itens"
                        :key="item.id"
                        class="inline-flex items-center gap-2 rounded-md border border-slate-200/80 bg-slate-50/80 px-2.5 py-1 text-xs dark:border-slate-800 dark:bg-slate-800/50"
                    >
                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ item.aluno_nome }}</span>
                        <span class="text-slate-400">•</span>
                        <span class="text-slate-500 dark:text-slate-400">{{ item.escola_nome }} ({{ item.turno }})</span>
                        <a
                            :href="route('rematricula.termo-pdf', { protocolo: sol.protocolo, item: item.id })"
                            target="_blank"
                            class="ml-1 inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                            title="Baixar Termo de Solicitação em PDF"
                        >
                            <Download class="h-3 w-3" />
                            <span>Termo PDF</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
