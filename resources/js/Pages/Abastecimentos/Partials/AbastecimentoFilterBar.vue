<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type {
    AbastecimentoDriverOption,
    AbastecimentoFilters,
    AbastecimentoVehicleOption,
    FuelTypeOption,
} from '@/types/abastecimento';
import { Filter, RotateCcw, Search } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    filters: AbastecimentoFilters;
    veiculos: AbastecimentoVehicleOption[];
    motoristas: AbastecimentoDriverOption[];
    tiposCombustivel: FuelTypeOption[];
}>();

const emit = defineEmits<{
    (e: 'update:filters', value: AbastecimentoFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const vehicleOptions = computed(() => [
    { value: '', label: 'Todos os veículos' },
    ...props.veiculos.map((v) => ({
        value: String(v.id),
        label: `${v.placa} - ${v.modelo}`,
    })),
]);

const driverOptions = computed(() => [
    { value: '', label: 'Todos os motoristas' },
    ...props.motoristas.map((m) => ({
        value: String(m.id),
        label: m.nome,
    })),
]);

const fuelOptions = computed(() => [
    { value: '', label: 'Todos os combustíveis' },
    ...props.tiposCombustivel,
]);

const updateField = (field: keyof AbastecimentoFilters, val: any) => {
    emit('update:filters', {
        ...props.filters,
        [field]: val,
    });
};
</script>

<template>
    <div class="rounded-lg border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <BaseInput
                    :model-value="filters.search || ''"
                    placeholder="Buscar posto, requisição, cupom..."
                    @update:model-value="updateField('search', $event)"
                    @keydown.enter="$emit('apply')"
                >
                    <template #prefix>
                        <Search class="h-4 w-4 text-slate-400" />
                    </template>
                </BaseInput>
            </div>

            <div>
                <BaseSelect
                    :model-value="filters.veiculo_id ? String(filters.veiculo_id) : ''"
                    :options="vehicleOptions"
                    @update:model-value="updateField('veiculo_id', $event)"
                />
            </div>

            <div>
                <BaseSelect
                    :model-value="filters.motorista_id ? String(filters.motorista_id) : ''"
                    :options="driverOptions"
                    @update:model-value="updateField('motorista_id', $event)"
                />
            </div>

            <div>
                <BaseSelect
                    :model-value="filters.tipo_combustivel || ''"
                    :options="fuelOptions"
                    @update:model-value="updateField('tipo_combustivel', $event)"
                />
            </div>

            <div class="flex items-center gap-2">
                <BaseButton
                    variant="primary"
                    class="flex-1"
                    @click="$emit('apply')"
                >
                    <Filter class="mr-1.5 h-4 w-4" />
                    Filtrar
                </BaseButton>

                <BaseButton
                    variant="outline"
                    title="Limpar filtros"
                    @click="$emit('reset')"
                >
                    <RotateCcw class="h-4 w-4" />
                </BaseButton>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-3 dark:border-slate-800/60 text-xs text-slate-500">
            <span class="font-medium">Período de serviço:</span>
            <div class="flex items-center gap-2">
                <input
                    type="date"
                    :value="filters.data_inicio || ''"
                    class="rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    @change="updateField('data_inicio', ($event.target as HTMLInputElement).value)"
                />
                <span>até</span>
                <input
                    type="date"
                    :value="filters.data_fim || ''"
                    class="rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    @change="updateField('data_fim', ($event.target as HTMLInputElement).value)"
                />
            </div>
        </div>
    </div>
</template>
