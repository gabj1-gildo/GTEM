<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { BairroFilters } from '@/types/bairro';
import { Filter, RotateCcw, Search } from 'lucide-vue-next';

const props = defineProps<{
    filters: BairroFilters;
}>();

const emit = defineEmits<{
    (e: 'update:filters', val: BairroFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const zonaOptions = [
    { label: 'Todas as Zonas', value: '' },
    { label: 'Zona Rural (Comunidades, Assentamentos, Distritos)', value: 'RURAL' },
    { label: 'Zona Urbana (Bairros da Cidade)', value: 'URBANA' },
];

const updateField = (key: keyof BairroFilters, value: any) => {
    emit('update:filters', {
        ...props.filters,
        [key]: value,
    });
};
</script>

<template>
    <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <form @submit.prevent="$emit('apply')">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <!-- 1. Busca por Nome -->
                <div class="sm:col-span-2">
                    <BaseInput
                        :model-value="filters.search || ''"
                        label="Pesquisar por Nome da Comunidade ou Bairro"
                        placeholder="Ex: Comunidade Nova Esperança, Bairro Santos Dumont..."
                        @update:model-value="updateField('search', $event)"
                    >
                        <template #prefix>
                            <Search class="h-4 w-4 text-slate-400" />
                        </template>
                    </BaseInput>
                </div>

                <!-- 2. Filtro por Zona -->
                <div>
                    <BaseSelect
                        :model-value="filters.zona || ''"
                        label="Zona Territorial"
                        :options="zonaOptions"
                        @update:model-value="updateField('zona', $event)"
                    />
                </div>
            </div>

            <!-- Botões -->
            <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <BaseButton
                    variant="outline"
                    size="sm"
                    type="button"
                    @click="$emit('reset')"
                >
                    <RotateCcw class="mr-1.5 h-3.5 w-3.5" />
                    Limpar Filtros
                </BaseButton>

                <BaseButton
                    variant="primary"
                    size="sm"
                    type="submit"
                >
                    <Filter class="mr-1.5 h-3.5 w-3.5" />
                    Filtrar Localidades
                </BaseButton>
            </div>
        </form>
    </div>
</template>
