<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { Link } from '@inertiajs/vue3';
import { ClipboardCheck, UserPlus } from 'lucide-vue-next';
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <ClipboardCheck class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Homologação de Rematrículas Familiares (SEMED)
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Análise de pedidos do portal público, conferência de irmãos (RN-09) e reserva automática de vagas (RN-01, RN-02).
            </p>
        </div>

        <div class="flex items-center gap-3">
            <Link :href="route('alunos.index', { action: 'create' })">
                <BaseButton variant="primary" class="shadow-sm">
                    <UserPlus class="mr-2 h-4 w-4" />
                    Nova Matrícula (Balcão)
                </BaseButton>
            </Link>
        </div>
    </div>
</template>
