<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { DriverFilters } from '@/types/driver';
import { RotateCcw, Search } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

const props = defineProps<{
    filters: DriverFilters;
}>();

const emit = defineEmits<{
    (e: 'update:filters', filters: DriverFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const form = reactive<DriverFilters>({
    search: props.filters.search || '',
    status: props.filters.status || '',
    categoria_cnh: props.filters.categoria_cnh || '',
    status_cnh: props.filters.status_cnh || '',
});

let debounceTimeout: any = null;

const onSearchInput = () => {
    clearTimeout(debounceTimeout);
    debounceTimeout = setTimeout(() => {
        emit('update:filters', { ...form });
        emit('apply');
    }, 400);
};

const onChangeFilter = () => {
    emit('update:filters', { ...form });
    emit('apply');
};

const handleReset = () => {
    form.search = '';
    form.status = '';
    form.categoria_cnh = '';
    form.status_cnh = '';
    emit('reset');
};

const isFiltered = computed(() => {
    return !!(form.search || form.status || form.categoria_cnh || form.status_cnh);
});
</script>

<template>
    <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <BaseInput
                    v-model="form.search"
                    placeholder="Buscar por nome, CPF ou número da CNH..."
                    @input="onSearchInput"
                >
                    <template #prefix>
                        <Search class="h-4 w-4 text-slate-400" />
                    </template>
                </BaseInput>
            </div>

            <div>
                <BaseSelect
                    v-model="form.categoria_cnh"
                    :options="[
                        { label: 'Todas as Categorias', value: '' },
                        { label: 'Categoria D', value: 'D' },
                        { label: 'Categoria AD', value: 'AD' },
                        { label: 'Categoria AE', value: 'AE' },
                    ]"
                    @change="onChangeFilter"
                />
            </div>

            <div>
                <BaseSelect
                    v-model="form.status_cnh"
                    :options="[
                        { label: 'Radar CNH (Todos)', value: '' },
                        { label: 'Regular (> 60 dias)', value: 'REGULAR' },
                        { label: 'Alerta (30 a 60 dias)', value: 'ALERTA' },
                        { label: 'Crítico (≤ 30 dias)', value: 'CRITICO' },
                        { label: 'Vencida', value: 'VENCIDA' },
                    ]"
                    @change="onChangeFilter"
                />
            </div>

            <div class="flex items-center gap-2">
                <BaseSelect
                    v-model="form.status"
                    class="w-full"
                    :options="[
                        { label: 'Todos os Status', value: '' },
                        { label: 'Ativo', value: 'ATIVO' },
                        { label: 'Férias', value: 'FERIAS' },
                        { label: 'Afastado', value: 'AFASTADO' },
                        { label: 'Inativo', value: 'INATIVO' },
                    ]"
                    @change="onChangeFilter"
                />

                <BaseButton
                    v-if="isFiltered"
                    variant="outline"
                    title="Limpar Filtros"
                    @click="handleReset"
                >
                    <RotateCcw class="h-4 w-4" />
                </BaseButton>
            </div>
        </div>
    </div>
</template>
