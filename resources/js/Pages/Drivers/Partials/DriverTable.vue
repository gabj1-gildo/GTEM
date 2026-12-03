<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { Driver, DriverPagination } from '@/types/driver';
import { Link } from '@inertiajs/vue3';
import { Edit2, Phone, Trash2, Users } from 'lucide-vue-next';

defineProps<{
    pagination: DriverPagination;
}>();

defineEmits<{
    (e: 'edit', driver: Driver): void;
    (e: 'delete', driver: Driver): void;
}>();

const { formatDate, formatCpf, formatPhone } = useFormatters();
</script>

<template>
    <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div v-if="pagination.data.length === 0" class="p-8">
            <EmptyState
                title="Nenhum motorista encontrado"
                description="Tente ajustar os filtros de busca ou cadastrar um novo motorista."
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-4">Motorista</th>
                        <th class="px-6 py-4">CNH & Categoria</th>
                        <th class="px-6 py-4">Radar Validade CNH (RN-05)</th>
                        <th class="px-6 py-4">Curso Escolar DETRAN</th>
                        <th class="px-6 py-4">Linha Titular</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/60">
                    <tr
                        v-for="driver in pagination.data"
                        :key="driver.id"
                        class="transition-colors hover:bg-slate-50/60 dark:hover:bg-slate-800/30"
                    >
                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-900 dark:text-slate-100">
                                {{ driver.nome }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                CPF: {{ formatCpf(driver.cpf) }}
                                <span v-if="driver.matricula_funcional"> • Matr: {{ driver.matricula_funcional }}</span>
                            </div>
                            <div v-if="driver.telefone" class="mt-0.5 flex items-center gap-1 text-xs text-slate-400">
                                <Phone class="h-3 w-3" />
                                <span>{{ formatPhone(driver.telefone) }}</span>
                            </div>
                            <div class="mt-1">
                                <span v-if="(driver as any).user" class="inline-flex items-center gap-1 rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                                    Login: {{ (driver as any).user.email }}
                                </span>
                                <span v-else class="text-[10px] text-slate-400 italic">
                                    Sem usuário de acesso
                                </span>
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-sm font-semibold text-slate-800 dark:text-slate-200">
                                    {{ driver.numero_cnh }}
                                </span>
                                <BaseBadge variant="neutral">
                                    Cat. {{ driver.categoria_cnh }}
                                </BaseBadge>
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-900 dark:text-slate-100">
                                {{ formatDate(driver.validade_cnh) }}
                            </div>
                            <div class="mt-1">
                                <BaseBadge
                                    v-if="driver.status_cnh === 'VENCIDA'"
                                    variant="danger"
                                >
                                    VENCIDA (Bloqueado)
                                </BaseBadge>
                                <BaseBadge
                                    v-else-if="driver.status_cnh === 'CRITICO'"
                                    variant="danger"
                                >
                                    Crítico ({{ driver.dias_cnh }}d restantes)
                                </BaseBadge>
                                <BaseBadge
                                    v-else-if="driver.status_cnh === 'ALERTA'"
                                    variant="warning"
                                >
                                    Alerta ({{ driver.dias_cnh }}d restantes)
                                </BaseBadge>
                                <BaseBadge
                                    v-else
                                    variant="success"
                                >
                                    Regular ({{ driver.dias_cnh }}d)
                                </BaseBadge>
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            <div v-if="driver.validade_curso_transporte_escolar">
                                <span class="text-xs text-slate-700 dark:text-slate-300">
                                    {{ formatDate(driver.validade_curso_transporte_escolar) }}
                                </span>
                                <div class="mt-1">
                                    <BaseBadge
                                        :variant="driver.status_curso === 'VENCIDO' ? 'danger' : driver.status_curso === 'ALERTA' ? 'warning' : 'info'"
                                    >
                                        {{ driver.status_curso === 'VENCIDO' ? 'Curso Vencido' : driver.status_curso === 'ALERTA' ? 'Vence em breve' : 'Em dia (5 anos)' }}
                                    </BaseBadge>
                                </div>
                            </div>
                            <div v-else>
                                <BaseBadge variant="neutral">
                                    Pendente / Sem Registro
                                </BaseBadge>
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            <div v-if="driver.linhas && driver.linhas.length > 0" class="flex flex-wrap gap-1">
                                <span
                                    v-for="l in driver.linhas"
                                    :key="l.id"
                                    class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-1 text-xs font-medium text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                                >
                                    {{ l.codigo_linha }} - {{ l.nome }}
                                </span>
                            </div>
                            <span v-else class="text-xs italic text-slate-400">
                                Reserva / Volante
                            </span>
                        </td>

                        <td class="px-6 py-4">
                            <BaseBadge
                                :variant="driver.status === 'ATIVO' ? 'success' : driver.status === 'FERIAS' ? 'info' : driver.status === 'AFASTADO' ? 'warning' : 'neutral'"
                            >
                                {{ driver.status }}
                            </BaseBadge>
                        </td>

                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800"
                                    title="Editar Motorista"
                                    @click="$emit('edit', driver)"
                                >
                                    <Edit2 class="h-4 w-4" />
                                </button>

                                <button
                                    type="button"
                                    class="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-rose-950/30"
                                    title="Inativar Motorista"
                                    @click="$emit('delete', driver)"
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
            class="flex items-center justify-between border-t border-slate-200/80 px-6 py-3 dark:border-slate-800"
        >
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Mostrando <span class="font-semibold">{{ pagination.data.length }}</span> de <span class="font-semibold">{{ pagination.total }}</span> motoristas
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
