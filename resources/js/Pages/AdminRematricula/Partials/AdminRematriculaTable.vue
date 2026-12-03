<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { RematriculaPagination, RematriculaRequest } from '@/types/rematricula-admin';
import { Link } from '@inertiajs/vue3';
import { Eye, FileText, Phone, Users } from 'lucide-vue-next';

defineProps<{
    pagination: RematriculaPagination;
}>();

defineEmits<{
    (e: 'view', request: RematriculaRequest): void;
}>();

const { formatDate, formatCpf, formatPhone } = useFormatters();
</script>

<template>
    <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div v-if="pagination.data.length === 0" class="p-8">
            <EmptyState
                title="Nenhuma solicitação de rematrícula encontrada"
                description="Tente ajustar os filtros ou aguarde novos envios pelo portal público."
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-4">Protocolo & Data</th>
                        <th class="px-6 py-4">Responsável Familiar</th>
                        <th class="px-6 py-4">Irmãos Solicitados (RN-09)</th>
                        <th class="px-6 py-4">Situação</th>
                        <th class="px-6 py-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/60">
                    <tr
                        v-for="item in pagination.data"
                        :key="item.id"
                        class="transition-colors hover:bg-slate-50/60 dark:hover:bg-slate-800/30"
                    >
                        <td class="px-6 py-4">
                            <span class="font-mono text-sm font-bold text-indigo-600 dark:text-indigo-400">
                                {{ item.protocolo }}
                            </span>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                Enviado em {{ formatDate(item.created_at) }}
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-900 dark:text-slate-100">
                                {{ item.responsavel?.nome || '—' }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                CPF: {{ item.responsavel?.cpf ? formatCpf(item.responsavel.cpf) : '—' }}
                                <span v-if="item.responsavel?.bairro"> • {{ item.responsavel.bairro }}</span>
                            </div>
                            <div v-if="item.responsavel?.telefone" class="mt-0.5 flex items-center gap-1 text-xs text-slate-400">
                                <Phone class="h-3 w-3" />
                                <span>{{ formatPhone(item.responsavel.telefone) }}</span>
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    v-for="alunoItem in item.itens"
                                    :key="alunoItem.id"
                                    class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    <Users class="h-3 w-3 text-indigo-500" />
                                    <span>{{ alunoItem.aluno?.nome }}</span>
                                    <span v-if="alunoItem.status === 'HOMOLOGADO'" class="text-[10px] text-emerald-600">✓</span>
                                    <span v-else-if="alunoItem.status === 'FILA_ESPERA'" class="text-[10px] text-amber-600">⏳ Fila</span>
                                </span>
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            <BaseBadge
                                :variant="item.status === 'HOMOLOGADO' ? 'success' : item.status === 'RECUSADO' ? 'danger' : 'warning'"
                            >
                                {{ item.status === 'HOMOLOGADO' ? 'Homologada' : item.status === 'RECUSADO' ? 'Indeferida' : 'Pendente de Análise' }}
                            </BaseBadge>
                            <div v-if="item.homologado_por" class="mt-1 text-[11px] text-slate-400">
                                Por {{ item.homologado_por.name }}
                            </div>
                        </td>

                        <td class="px-6 py-4 text-right">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-950/60 dark:text-indigo-300 dark:hover:bg-indigo-900/60"
                                @click="$emit('view', item)"
                            >
                                <Eye class="h-3.5 w-3.5" />
                                Analisar Pedido
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <div
            v-if="pagination.links && pagination.links.length > 3"
            class="flex items-center justify-between border-t border-slate-200/80 px-6 py-3 dark:border-slate-800"
        >
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Mostrando <span class="font-semibold">{{ pagination.data.length }}</span> de <span class="font-semibold">{{ pagination.total }}</span> solicitações
            </p>
            <div class="flex items-center gap-1">
                <Component
                    :is="link.url ? Link : 'span'"
                    v-for="(link, i) in pagination.links"
                    :key="i"
                    :href="link.url || undefined"
                    class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors"
                    :class="[
                        link.active
                            ? 'bg-indigo-600 text-white'
                            : link.url
                            ? 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                            : 'cursor-not-allowed text-slate-400 dark:text-slate-600'
                    ]"
                    v-html="link.label"
                />
            </div>
        </div>
    </div>
</template>
