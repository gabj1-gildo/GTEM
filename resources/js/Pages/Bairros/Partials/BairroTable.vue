<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type { BairroItem, BairroPagination } from '@/types/bairro';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Building2,
    Bus,
    Edit3,
    MapPin,
    Trash2,
    Trees,
} from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    bairros: BairroPagination;
}>();

defineEmits<{
    (e: 'edit', item: BairroItem): void;
    (e: 'delete', item: BairroItem): void;
}>();

const page = usePage<any>();
const canManageBairros = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});

const formatDate = (dateStr?: string) => {
    if (!dateStr) return '—';
    const date = new Date(dateStr);
    return date.toLocaleDateString('pt-BR');
};
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div v-if="bairros.data.length === 0" class="p-8">
            <EmptyState
                title="Nenhuma localidade encontrada"
                description="Cadastre uma nova comunidade rural ou bairro, ou ajuste os filtros de busca."
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Nome da Comunidade / Bairro</th>
                        <th class="px-5 py-3.5">Zona Territorial</th>
                        <th class="px-5 py-3.5">Linhas de Transporte Atendidas</th>
                        <th class="px-5 py-3.5">Cadastrado em</th>
                        <th class="px-5 py-3.5 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr
                        v-for="bairro in bairros.data"
                        :key="bairro.id"
                        class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40"
                    >
                        <!-- Nome -->
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-400">
                                    <MapPin class="h-4 w-4" />
                                </div>
                                <div>
                                    <p class="font-bold text-slate-900 dark:text-slate-100">
                                        {{ bairro.nome }}
                                    </p>
                                    <span class="text-[11px] text-slate-400">
                                        Identificador: #{{ bairro.id }}
                                    </span>
                                </div>
                            </div>
                        </td>

                        <!-- Zona Territorial -->
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <span
                                v-if="bairro.zona === 'RURAL'"
                                class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800"
                            >
                                <Trees class="h-3 w-3" />
                                Zona Rural
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-md bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700 border border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800"
                            >
                                <Building2 class="h-3 w-3" />
                                Zona Urbana
                            </span>
                        </td>

                        <!-- Linhas Atendidas -->
                        <td class="px-5 py-3.5">
                            <div v-if="bairro.linhas && bairro.linhas.length > 0" class="flex flex-wrap items-center gap-1.5">
                                <span
                                    v-for="linha in bairro.linhas"
                                    :key="linha.id"
                                    class="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    <Bus class="h-3 w-3 text-indigo-500" />
                                    {{ linha.nome }} ({{ linha.turno }})
                                </span>
                            </div>
                            <span v-else class="text-xs text-slate-400 italic">
                                Nenhuma rota vinculada
                            </span>
                        </td>

                        <!-- Data de Cadastro -->
                        <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">
                            {{ formatDate(bairro.created_at) }}
                        </td>

                        <!-- Ações -->
                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                            <div v-if="canManageBairros" class="flex items-center justify-end gap-1.5">
                                <button
                                    type="button"
                                    class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    title="Editar comunidade / bairro"
                                    @click="$emit('edit', bairro)"
                                >
                                    <Edit3 class="h-4 w-4" />
                                </button>

                                <button
                                    type="button"
                                    class="rounded-md p-1.5 text-rose-500 hover:bg-rose-50 hover:text-rose-700 dark:hover:bg-rose-950/40"
                                    title="Excluir comunidade / bairro"
                                    @click="$emit('delete', bairro)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                            <span v-else class="text-[11px] font-medium text-slate-400">
                                Somente leitura
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <div
            v-if="bairros.links.length > 3"
            class="flex items-center justify-between border-t border-slate-200 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-900/50"
        >
            <div class="text-xs text-slate-500 dark:text-slate-400">
                Exibindo <span class="font-semibold">{{ bairros.from || 0 }}</span> a <span class="font-semibold">{{ bairros.to || 0 }}</span> de <span class="font-semibold">{{ bairros.total }}</span> registros
            </div>

            <div class="flex items-center gap-1">
                <template v-for="(link, i) in bairros.links" :key="i">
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
