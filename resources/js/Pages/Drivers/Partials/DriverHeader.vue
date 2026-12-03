<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { Link } from '@inertiajs/vue3';
import { Calendar, Plus, UserCheck, Users } from 'lucide-vue-next';

defineEmits<{
    (e: 'open-create-driver'): void;
    (e: 'open-create-monitor'): void;
    (e: 'open-escala'): void;
}>();
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <Users class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Motoristas, Monitores & Escalas
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Radar de CNH categorias D/E, cursos CONTRAN 789/2020 e escalas de trabalho (RN-05, RN-06).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <BaseButton
                variant="outline"
                @click="$emit('open-create-monitor')"
            >
                <UserCheck class="mr-2 h-4 w-4 text-emerald-600" />
                Monitores
            </BaseButton>

            <Link
                :href="route('planejamento-escalas.index')"
                class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50/70 px-3.5 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300"
            >
                <Calendar class="mr-2 h-4 w-4 text-indigo-600" />
                Planejamento Mensal / Anual
            </Link>

            <BaseButton
                variant="secondary"
                @click="$emit('open-escala')"
            >
                <Calendar class="mr-2 h-4 w-4 text-indigo-600" />
                Escala Rápida
            </BaseButton>

            <BaseButton
                variant="primary"
                @click="$emit('open-create-driver')"
            >
                <Plus class="mr-2 h-4 w-4" />
                Novo Motorista
            </BaseButton>
        </div>
    </div>
</template>
