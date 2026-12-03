<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import type { UserStats } from '@/types/user';
import { Send, ShieldCheck, UserPlus, Users } from 'lucide-vue-next';

defineProps<{
    stats: UserStats;
}>();

defineEmits<{
    (e: 'new-user'): void;
    (e: 'invite-user'): void;
}>();
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                    <Users class="h-5 w-5" />
                </div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-2xl">
                    Usuários e Permissões
                </h1>
            </div>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span>Gestão dos operadores municipais, controle de acesso e níveis de autorização da SEMED.</span>
                <span
                    v-if="stats.online !== undefined"
                    class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-500 animate-pulse" />
                    {{ stats.online }} Online agora
                </span>
                <span
                    v-if="stats.ativos !== undefined"
                    class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                    {{ stats.ativos }} Ativos
                </span>
                <span
                    v-if="stats.inativos !== undefined && stats.inativos > 0"
                    class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500" />
                    {{ stats.inativos }} Inativos (Histórico preservado)
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Botão Convidar por Link -->
            <BaseButton variant="outline" type="button" @click="$emit('invite-user')">
                <Send class="h-4 w-4 mr-1.5 text-indigo-500" />
                <span>Convidar Operador</span>
                <span
                    v-if="stats.convites_pendentes"
                    class="ml-1.5 rounded-full bg-amber-100 px-1.5 py-0.2 text-[10px] font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300"
                    title="Convites pendentes de aceite"
                >
                    {{ stats.convites_pendentes }}
                </span>
            </BaseButton>

            <!-- Botão Inserção Direta -->
            <BaseButton variant="primary" type="button" @click="$emit('new-user')">
                <UserPlus class="h-4 w-4 mr-1.5" />
                <span>Novo Operador</span>
            </BaseButton>
        </div>
    </div>


    <!-- Cards Rápidos de Distribuição de Perfis -->
    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">ADMIN</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-xl font-black text-slate-900 dark:text-slate-100">{{ stats.admins }}</span>
                <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950 dark:text-rose-300">Acesso Total</span>
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Manutenção</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-xl font-black text-slate-900 dark:text-slate-100">{{ stats.gestores_frota }}</span>
                <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-950 dark:text-amber-300">Frota & O.S.</span>
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Atendente Adm.</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-xl font-black text-slate-900 dark:text-slate-100">{{ stats.atendentes }}</span>
                <span class="rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-950 dark:text-blue-300">Geral Operacional</span>
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Motoristas & Monitores</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-xl font-black text-slate-900 dark:text-slate-100">{{ (stats.motoristas || 0) + stats.monitores }}</span>
                <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                    {{ stats.motoristas || 0 }} Mot. • {{ stats.monitores }} Mon.
                </span>
            </div>
        </div>
    </div>
</template>
