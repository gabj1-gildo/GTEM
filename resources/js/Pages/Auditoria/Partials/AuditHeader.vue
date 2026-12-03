<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { Download, ShieldCheck } from 'lucide-vue-next';

defineProps<{
    filters: Record<string, any>;
}>();

const buildExportUrl = (filters: Record<string, any>) => {
    const params = new URLSearchParams();
    Object.entries(filters).forEach(([k, v]) => {
        if (v !== null && v !== undefined && v !== '') {
            params.append(k, String(v));
        }
    });
    const qs = params.toString();
    return route('auditoria.export-csv') + (qs ? `?${qs}` : '');
};
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded-lg bg-indigo-50 p-2.5 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <ShieldCheck class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Trilha de Auditoria & Segurança Operacional
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Registro imutável de todas as alterações cadastrais, transferências de rotas e homologações, com snapshots (fotografia antes vs. depois) no momento exato de cada operação.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a :href="buildExportUrl(filters)" target="_blank" rel="noopener noreferrer">
                <BaseButton variant="outline" size="sm">
                    <Download class="mr-1.5 h-4 w-4" />
                    Exportar Trilha (CSV)
                </BaseButton>
            </a>
        </div>
    </div>
</template>
