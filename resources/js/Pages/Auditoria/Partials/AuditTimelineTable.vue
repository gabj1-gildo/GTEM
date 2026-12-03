<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type { AuditLogItem, AuditPagination } from '@/types/audit';
import { Link } from '@inertiajs/vue3';
import { Camera, Clock, Globe, Shield, User } from 'lucide-vue-next';

defineProps<{
    logs: AuditPagination;
}>();

defineEmits<{
    (e: 'view-snapshot', log: AuditLogItem): void;
}>();

const formatDateTime = (dateStr: string) => {
    if (!dateStr) return '—';
    const date = new Date(dateStr);
    return date.toLocaleString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
};

const getModuleBadge = (module: string) => {
    switch (module.toLowerCase()) {
        case 'veiculos':
            return { variant: 'info' as const, label: 'Veículos' };
        case 'linhas':
        case 'rotas':
            return { variant: 'success' as const, label: 'Rotas' };
        case 'rematriculas':
            return { variant: 'warning' as const, label: 'Rematrículas' };
        case 'usuarios':
            return { variant: 'danger' as const, label: 'Usuários' };
        default:
            return { variant: 'neutral' as const, label: module };
    }
};

const getActionBadge = (action: string) => {
    switch (action.toLowerCase()) {
        case 'criar':
        case 'cadastro':
            return { variant: 'success' as const, label: 'Cadastro' };
        case 'atualizar':
        case 'edicao':
        case 'atualizar_item':
            return { variant: 'info' as const, label: 'Alteração' };
        case 'excluir':
        case 'inativar':
            return { variant: 'danger' as const, label: 'Exclusão' };
        default:
            return { variant: 'neutral' as const, label: action };
    }
};
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div v-if="logs.data.length === 0" class="p-8">
            <EmptyState
                title="Nenhum registro de auditoria encontrado"
                description="Não há logs correspondentes aos filtros aplicados."
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Data / Hora</th>
                        <th class="px-5 py-3.5">Operador & Origem</th>
                        <th class="px-5 py-3.5">Módulo</th>
                        <th class="px-5 py-3.5">Ação</th>
                        <th class="px-5 py-3.5">Descrição da Operação</th>
                        <th class="px-5 py-3.5 text-right">Fotografia (Snapshot)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr
                        v-for="log in logs.data"
                        :key="log.id"
                        class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40"
                    >
                        <!-- Data/Hora -->
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <div class="flex items-center gap-1.5 font-mono text-xs font-medium text-slate-800 dark:text-slate-200">
                                <Clock class="h-3.5 w-3.5 text-slate-400" />
                                <span>{{ formatDateTime(log.created_at) }}</span>
                            </div>
                        </td>

                        <!-- Operador -->
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    <User class="h-3.5 w-3.5" />
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">
                                        {{ log.user_name }}
                                    </p>
                                    <div class="flex items-center gap-2 text-[11px] text-slate-400">
                                        <span v-if="log.user?.role" class="uppercase font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ log.user.role }}
                                        </span>
                                        <span v-if="log.ip_address" class="flex items-center gap-0.5">
                                            <Globe class="h-2.5 w-2.5" />
                                            {{ log.ip_address }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Módulo -->
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <BaseBadge :variant="getModuleBadge(log.module).variant">
                                {{ getModuleBadge(log.module).label }}
                            </BaseBadge>
                        </td>

                        <!-- Ação -->
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <BaseBadge :variant="getActionBadge(log.action).variant">
                                {{ getActionBadge(log.action).label }}
                            </BaseBadge>
                        </td>

                        <!-- Descrição -->
                        <td class="px-5 py-3.5">
                            <p class="text-xs font-medium text-slate-700 dark:text-slate-300">
                                {{ log.description }}
                            </p>
                            <span v-if="log.record_id" class="text-[10px] text-slate-400">
                                ID do Registro: #{{ log.record_id }}
                            </span>
                        </td>

                        <!-- Ação de Ver Snapshot -->
                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                            <button
                                v-if="log.snapshot_before || log.snapshot_after"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-md border border-indigo-200 bg-indigo-50/70 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 shadow-2xs transition hover:bg-indigo-100 dark:border-indigo-900/60 dark:bg-indigo-950/40 dark:text-indigo-300 dark:hover:bg-indigo-900/60"
                                @click="$emit('view-snapshot', log)"
                            >
                                <Camera class="h-3.5 w-3.5" />
                                <span>Ver Fotografia</span>
                            </button>
                            <span v-else class="text-xs text-slate-400 italic">
                                Sem snapshot
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <div
            v-if="logs.links.length > 3"
            class="flex items-center justify-between border-t border-slate-200 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-900/50"
        >
            <div class="text-xs text-slate-500 dark:text-slate-400">
                Exibindo <span class="font-semibold">{{ logs.from || 0 }}</span> a <span class="font-semibold">{{ logs.to || 0 }}</span> de <span class="font-semibold">{{ logs.total }}</span> registros
            </div>

            <div class="flex items-center gap-1">
                <template v-for="(link, i) in logs.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        class="rounded px-2.5 py-1 text-xs font-medium transition"
                        :class="link.active ? 'bg-indigo-600 text-white font-bold' : 'text-slate-600 hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-slate-800'"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="px-2.5 py-1 text-xs text-slate-400"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>
    </div>
</template>
