<script setup lang="ts">
import type { AuditStats } from '@/types/audit';
import { Activity, Clock, ShieldAlert, Users } from 'lucide-vue-next';

defineProps<{
    stats: AuditStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- 1. Total Geral de Eventos -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Total de Eventos
                </span>
                <span class="rounded-md bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <Activity class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ stats.total_eventos }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Registros gravados na trilha
            </p>
        </div>

        <!-- 2. Eventos Hoje -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Operações Hoje
                </span>
                <span class="rounded-md bg-emerald-50 p-2 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <Clock class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ stats.eventos_hoje }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Ações efetuadas nas últimas 24 horas
            </p>
        </div>

        <!-- 3. Operadores Únicos -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Operadores Auditados
                </span>
                <span class="rounded-md bg-sky-50 p-2 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400">
                    <Users class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ stats.total_operadores }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Usuários com ações no sistema
            </p>
        </div>

        <!-- 4. Módulo Mais Ativo -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Módulo Mais Modificado
                </span>
                <span class="rounded-md bg-amber-50 p-2 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                    <ShieldAlert class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold capitalize text-slate-900 dark:text-slate-100">
                {{ stats.modulo_mais_ativo }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Maior volume de alterações registradas
            </p>
        </div>
    </div>
</template>
