<script setup lang="ts">
import type { EscolaStats } from '@/types/escola';
import { Building2, CheckCircle2, GraduationCap, MapPin, School } from 'lucide-vue-next';

defineProps<{
    stats: EscolaStats;
}>();
</script>

<template>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <!-- Card 1: Total Escolas -->
        <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total de Escolas</span>
                <span class="rounded bg-blue-50 p-1.5 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                    <School class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ stats.total_escolas }}
                </span>
                <span class="text-[11px] text-emerald-600 dark:text-emerald-400">
                    {{ stats.escolas_ativas }} ativas
                </span>
            </div>
        </div>

        <!-- Card 2: Rede Municipal -->
        <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rede Municipal</span>
                <span class="rounded bg-emerald-50 p-1.5 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <Building2 class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ stats.rede_municipal }}
                </span>
                <span class="text-[11px] text-slate-400">
                    unidades SEMED
                </span>
            </div>
        </div>

        <!-- Card 3: Rede Estadual -->
        <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rede Estadual</span>
                <span class="rounded bg-indigo-50 p-1.5 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <GraduationCap class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ stats.rede_estadual }}
                </span>
                <span class="text-[11px] text-slate-400">
                    SRE Pirapora
                </span>
            </div>
        </div>

        <!-- Card 4: Bairros & Comunidades -->
        <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Bairros Mapeados</span>
                <span class="rounded bg-amber-50 p-1.5 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                    <MapPin class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ stats.total_bairros }}
                </span>
                <span class="text-[11px] text-slate-400">
                    urbano + rural
                </span>
            </div>
        </div>
    </div>
</template>
