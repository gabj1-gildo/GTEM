<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { usePage } from '@inertiajs/vue3';
import { Building2, Plus } from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits<{
    (e: 'new'): void;
}>();

const page = usePage<any>();
const canManageSchools = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded-md bg-[#0F2942]/10 p-2 text-[#0F2942] border border-[#0F2942]/15 dark:bg-blue-950/60 dark:text-blue-400">
                    <Building2 class="h-5 w-5" />
                </span>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                        Escolas e Zoneamento Escolar
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Gestão das unidades escolares de Pirapora, configuração de turnos, séries atendidas e integração com linhas de transporte.
                    </p>
                </div>
            </div>
        </div>

        <div v-if="canManageSchools" class="flex items-center gap-2">
            <BaseButton
                variant="primary"
                @click="$emit('new')"
            >
                <Plus class="mr-1.5 h-4 w-4" />
                Nova Escola
            </BaseButton>
        </div>
    </div>
</template>
