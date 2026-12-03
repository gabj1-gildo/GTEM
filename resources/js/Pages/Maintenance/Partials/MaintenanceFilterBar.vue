<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { MaintenanceFilters, MaintenanceVehicleOption } from '@/types/maintenance';
import { RotateCcw, Search } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';

const props = defineProps<{
    filters: MaintenanceFilters;
    veiculos: MaintenanceVehicleOption[];
}>();

const emit = defineEmits<{
    (e: 'update:filters', filters: MaintenanceFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const form = reactive<MaintenanceFilters>({
    search: props.filters.search || '',
    veiculo_id: props.filters.veiculo_id || '',
    tipo: props.filters.tipo || '',
});

watch(
    () => props.filters,
    (newVal) => {
        form.search = newVal.search || '';
        form.veiculo_id = newVal.veiculo_id || '';
        form.tipo = newVal.tipo || '';
    },
    { deep: true }
);

let debounceTimeout: any = null;

const onSearchInput = () => {
    clearTimeout(debounceTimeout);
    debounceTimeout = setTimeout(() => {
        emit('update:filters', { ...form });
        emit('apply');
    }, 350);
};

const onChangeFilter = () => {
    emit('update:filters', { ...form });
    emit('apply');
};

const handleReset = () => {
    form.search = '';
    form.veiculo_id = '';
    form.tipo = '';
    emit('update:filters', { ...form });
    emit('reset');
};

const veiculoOptions = computed(() => [
    { label: 'Todos os Veículos', value: '' },
    ...props.veiculos.map((v) => ({ label: `${v.placa} - ${v.modelo}`, value: String(v.id) })),
]);
</script>

<template>
    <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <!-- Busca Geral -->
            <div class="lg:col-span-2">
                <BaseInput
                    v-model="form.search"
                    placeholder="Buscar por O.S., serviço executado, oficina ou placa..."
                    @input="onSearchInput"
                >
                    <template #prefix>
                        <Search class="h-4 w-4 text-slate-400" />
                    </template>
                </BaseInput>
            </div>

            <!-- Filtro Veículo -->
            <div>
                <BaseSelect
                    v-model="form.veiculo_id"
                    :options="veiculoOptions"
                    @change="onChangeFilter"
                />
            </div>

            <!-- Filtro Tipo -->
            <div>
                <BaseSelect
                    v-model="form.tipo"
                    :options="[
                        { label: 'Todos os Tipos', value: '' },
                        { label: 'Preventiva', value: 'PREVENTIVA' },
                        { label: 'Corretiva', value: 'CORRETIVA' },
                    ]"
                    @change="onChangeFilter"
                />
            </div>

            <!-- Botão Limpar -->
            <div class="flex items-center gap-2">
                <BaseButton
                    variant="outline"
                    class="w-full"
                    @click="handleReset"
                >
                    <RotateCcw class="mr-1.5 h-3.5 w-3.5" />
                    Limpar
                </BaseButton>
            </div>
        </div>
    </div>
</template>
