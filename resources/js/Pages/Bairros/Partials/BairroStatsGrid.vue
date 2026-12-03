<script setup lang="ts">
import type { BairroStats } from '@/types/bairro';
import { Building2, Bus, MapPin, Trees } from 'lucide-vue-next';

defineProps<{
    stats: BairroStats;
}>();
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- 1. Total Cadastrado -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Total de Localidades
                </span>
                <span class="rounded-md bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <MapPin class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ stats.total }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Localidades mapeadas no município
            </p>
        </div>

        <!-- 2. Comunidades Rurais -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Comunidades Rurais
                </span>
                <span class="rounded-md bg-emerald-50 p-2 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <Trees class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ stats.rurais }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Distritos, povoados e assentamentos
            </p>
        </div>

        <!-- 3. Bairros Urbanos -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Bairros Urbanos
                </span>
                <span class="rounded-md bg-sky-50 p-2 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400">
                    <Building2 class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ stats.urbanos }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Setores e bairros da sede urbana
            </p>
        </div>

        <!-- 4. Atendidos por Rotas -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Com Transporte Ativo
                </span>
                <span class="rounded-md bg-amber-50 p-2 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                    <Bus class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ stats.atendidos }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Localidades atendidas por ao menos 1 linha
            </p>
        </div>
    </div>
</template>
