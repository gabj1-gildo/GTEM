<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { MonitorItem } from '@/types/driver';
import { Edit2, Plus, Power, UserCheck } from 'lucide-vue-next';

defineProps<{
    monitores: MonitorItem[];
}>();

defineEmits<{
    (e: 'create'): void;
    (e: 'edit', monitor: MonitorItem): void;
    (e: 'toggle-status', monitor: MonitorItem): void;
}>();

const { formatCpf, formatPhone } = useFormatters();
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-3 border-b border-slate-200/80 bg-slate-50/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-800/40">
            <div class="flex items-center gap-2">
                <UserCheck class="h-4 w-4 text-emerald-600" />
                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    Quadro de Monitores de Rota ({{ monitores.length }})
                </span>
            </div>

            <BaseButton variant="primary" size="sm" @click="$emit('create')">
                <Plus class="mr-1.5 h-3.5 w-3.5" />
                Novo Monitor
            </BaseButton>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200/80 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Monitor Escolar</th>
                        <th class="px-4 py-3">CPF / Matrícula</th>
                        <th class="px-4 py-3">Telefone</th>
                        <th class="px-4 py-3">Rotas Titulares</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    <tr
                        v-for="mon in monitores"
                        :key="mon.id"
                        class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                    >
                        <td class="px-4 py-3 font-bold text-slate-900 dark:text-slate-100">
                            {{ mon.nome }}
                            <div class="mt-0.5 font-normal">
                                <span v-if="(mon as any).user" class="inline-flex items-center gap-1 rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                                    Login: {{ (mon as any).user.email }}
                                </span>
                                <span v-else class="text-[10px] text-slate-400 italic">
                                    Sem usuário de acesso
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-mono text-xs text-slate-700 dark:text-slate-300">
                                {{ mon.cpf ? formatCpf(mon.cpf) : 'Não informado' }}
                            </div>
                            <div v-if="mon.matricula_funcional" class="text-[10px] text-slate-400">
                                Matrícula: {{ mon.matricula_funcional }}
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            {{ mon.telefone ? formatPhone(mon.telefone) : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <div v-if="mon.linhas && mon.linhas.length > 0" class="flex flex-wrap gap-1">
                                <span
                                    v-for="linha in mon.linhas"
                                    :key="linha.id"
                                    class="inline-flex items-center rounded bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                                >
                                    {{ linha.nome }}
                                </span>
                            </div>
                            <span v-else class="text-[11px] italic text-slate-400">Volante / Reserva</span>
                        </td>
                        <td class="px-4 py-3">
                            <BaseBadge :variant="mon.status === 'ATIVO' ? 'success' : 'neutral'">
                                {{ mon.status }}
                            </BaseBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1">
                                <button
                                    type="button"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    title="Editar monitor"
                                    @click="$emit('edit', mon)"
                                >
                                    <Edit2 class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"
                                    :class="mon.status === 'ATIVO' ? 'hover:text-rose-600' : 'hover:text-emerald-600'"
                                    :title="mon.status === 'ATIVO' ? 'Inativar monitor' : 'Reativar monitor'"
                                    @click="$emit('toggle-status', mon)"
                                >
                                    <Power class="h-4 w-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="monitores.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                            Nenhum monitor escolar cadastrado.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

