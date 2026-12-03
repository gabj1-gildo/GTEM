<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { usePage } from '@inertiajs/vue3';
import { Bus, Plus } from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits<{
    (e: 'open-create'): void;
}>();

const page = usePage<any>();
const canManageVehicles = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'gestor_frota', 'atendente'].includes(role);
});
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <Bus class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Gestão da Frota Municipal
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Inventário de veículos escolares, monitoramento de odômetro, vistorias do Detran e prevenção de falhas.
            </p>
        </div>

        <div v-if="canManageVehicles" class="flex items-center gap-3">
            <BaseButton
                variant="primary"
                @click="$emit('open-create')"
            >
                <Plus class="mr-2 h-4 w-4" />
                Cadastrar Veículo
            </BaseButton>
        </div>
    </div>
</template>
