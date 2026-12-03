<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import type { SystemUser } from '@/types/user';
import { Edit2, LogOut, Power } from 'lucide-vue-next';

defineProps<{
    users: {
        data: SystemUser[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        current_page: number;
        last_page: number;
        total: number;
    };
    currentUserId?: number;
}>();

defineEmits<{
    (e: 'edit', user: SystemUser): void;
    (e: 'toggle-status', user: SystemUser): void;
    (e: 'terminate-session', user: SystemUser): void;
}>();

const getRoleBadge = (role: string) => {
    switch (role) {
        case 'admin':
            return { label: 'Administrador Geral', variant: 'danger' as const };
        case 'gestor_frota':
            return { label: 'Gestor de Frota', variant: 'warning' as const };
        case 'atendente':
            return { label: 'Atendente SEMED', variant: 'info' as const };
        case 'motorista':
            return { label: 'Motorista Escolar', variant: 'success' as const };
        case 'monitor':
            return { label: 'Monitor Escolar', variant: 'success' as const };
        default:
            return { label: role, variant: 'neutral' as const };
    }
};
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200/80 bg-slate-50/80 uppercase tracking-wider text-[11px] font-bold text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Nome do Operador</th>
                        <th class="px-4 py-3.5">E-mail Institucional</th>
                        <th class="px-4 py-3.5">Perfil de Acesso</th>
                        <th class="px-4 py-3.5">Conexão / Sessão</th>
                        <th class="px-4 py-3.5">Situação</th>
                        <th class="px-4 py-3.5 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                        :class="{ 'opacity-65 bg-slate-50/50 dark:bg-slate-900/40': !user.ativo }"
                    >
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    {{ user.name.charAt(0).toUpperCase() }}
                                </div>
                                <div>
                                    <span class="font-bold text-slate-900 dark:text-slate-100 block">
                                        {{ user.name }}
                                        <span v-if="user.id === currentUserId" class="ml-1 text-[10px] text-blue-600 font-semibold">(Você)</span>
                                    </span>
                                    <span v-if="user.cpf" class="text-[11px] text-slate-400 font-mono">
                                        CPF: {{ user.cpf }}
                                    </span>
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-3.5 font-medium text-slate-700 dark:text-slate-300">
                            {{ user.email }}
                        </td>

                        <td class="px-4 py-3.5">
                            <BaseBadge :variant="getRoleBadge(user.role).variant">
                                {{ getRoleBadge(user.role).label }}
                            </BaseBadge>

                            <!-- Vínculo com Motorista ou Monitor -->
                            <div v-if="user.role === 'motorista'" class="mt-1">
                                <span v-if="user.motorista" class="inline-flex items-center text-[10px] text-blue-600 dark:text-blue-400 font-medium">
                                    Condutor: {{ user.motorista.nome }}
                                </span>
                                <span v-else class="inline-flex items-center text-[10px] text-amber-600 dark:text-amber-400 font-medium">
                                    ⚠️ Não vinculado
                                </span>
                            </div>

                            <div v-else-if="user.role === 'monitor'" class="mt-1">
                                <span v-if="user.monitor" class="inline-flex items-center text-[10px] text-indigo-600 dark:text-indigo-400 font-medium">
                                    Monitor: {{ user.monitor.nome }}
                                </span>
                                <span v-else class="inline-flex items-center text-[10px] text-amber-600 dark:text-amber-400 font-medium">
                                    ⚠️ Não vinculado
                                </span>
                            </div>
                        </td>

                        <!-- Conexão / Presença em Tempo Real -->
                        <td class="px-4 py-3.5">
                            <div v-if="user.is_online" class="space-y-0.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-[10.5px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse" />
                                    Online agora
                                </span>
                                <div class="text-[10px] text-slate-400 font-mono flex items-center gap-1">
                                    <span v-if="user.ip_address">IP: {{ user.ip_address }}</span>
                                    <span v-if="user.active_sessions_count && user.active_sessions_count > 1" class="text-blue-600 font-bold" title="Sessões simultâneas">
                                        ({{ user.active_sessions_count }} sessões)
                                    </span>
                                </div>
                            </div>
                            <div v-else class="space-y-0.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[10.5px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400" />
                                    Offline
                                </span>
                                <div class="text-[10px] text-slate-400 truncate max-w-[130px]" :title="user.last_activity_human">
                                    {{ user.last_activity_human === 'Nunca' ? 'Nunca acessou' : `Visto ${user.last_activity_human}` }}
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-3.5">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                :class="user.ativo ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="user.ativo ? 'bg-emerald-500' : 'bg-rose-500'" />
                                {{ user.ativo ? 'Ativo' : 'Inativo (Acesso Bloqueado)' }}
                            </span>
                        </td>

                        <td class="px-4 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <!-- Botão Encerrar Sessão -->
                                <button
                                    v-if="user.active_sessions_count && user.active_sessions_count > 0 && user.id !== currentUserId"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-300 dark:hover:bg-amber-900/50 transition"
                                    title="Encerrar remotamente a sessão ativa deste operador"
                                    @click="$emit('terminate-session', user)"
                                >
                                    <LogOut class="h-3.5 w-3.5 text-amber-600 dark:text-amber-400" />
                                    <span>Desconectar</span>
                                </button>

                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                    title="Editar operador"
                                    @click="$emit('edit', user)"
                                >
                                    <Edit2 class="h-3.5 w-3.5" />
                                    <span>Editar</span>
                                </button>

                                <button
                                    v-if="user.id !== currentUserId"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded border px-2.5 py-1 text-[11px] font-semibold transition"
                                    :class="user.ativo
                                        ? 'border-rose-200 bg-rose-50/70 text-rose-700 hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
                                        : 'border-emerald-200 bg-emerald-50/70 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'"
                                    :title="user.ativo ? 'Inativar conta (bloqueia o acesso mantendo registros)' : 'Reativar conta'"
                                    @click="$emit('toggle-status', user)"
                                >
                                    <Power class="h-3.5 w-3.5" />
                                    <span>{{ user.ativo ? 'Inativar' : 'Reativar' }}</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
