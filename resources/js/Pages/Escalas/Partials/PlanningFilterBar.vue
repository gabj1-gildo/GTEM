<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { PlanningFilters, PlanningOptions } from '@/types/planejamento-escala';
import { Filter, RotateCcw } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    filters: PlanningFilters;
    options: PlanningOptions;
}>();

const emit = defineEmits<{
    (e: 'update:filters', value: PlanningFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const mesOptions = computed(() => props.options.meses.map((m) => ({
    value: String(m.value),
    label: m.label,
})));

const anoOptions = computed(() => props.options.anos.map((a) => ({
    value: String(a),
    label: String(a),
})));

const linhaOptions = computed(() => [
    { value: '', label: 'Todas as rotas / linhas' },
    ...props.options.linhas.map((l) => ({
        value: String(l.id),
        label: l.nome,
    })),
]);

const updateField = (field: keyof PlanningFilters, val: any) => {
    emit('update:filters', {
        ...props.filters,
        [field]: val,
    });
};
</script>

<template>
    <div class="rounded-lg border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5">
            <div>
                <BaseSelect
                    :model-value="String(filters.mes)"
                    label="Mês de Referência"
                    :options="mesOptions"
                    @update:model-value="updateField('mes', Number($event)); $emit('apply')"
                />
            </div>

            <div>
                <BaseSelect
                    :model-value="String(filters.ano)"
                    label="Ano Letivo"
                    :options="anoOptions"
                    @update:model-value="updateField('ano', Number($event)); $emit('apply')"
                />
            </div>

            <div class="lg:col-span-2">
                <BaseSelect
                    :model-value="filters.linha_id ? String(filters.linha_id) : ''"
                    label="Filtrar por Rota Específica"
                    :options="linhaOptions"
                    @update:model-value="updateField('linha_id', $event); $emit('apply')"
                />
            </div>

            <div class="flex items-end gap-2">
                <BaseButton
                    variant="primary"
                    class="flex-1 h-9"
                    @click="$emit('apply')"
                >
                    <Filter class="mr-1.5 h-4 w-4" />
                    Filtrar
                </BaseButton>

                <BaseButton
                    variant="outline"
                    class="h-9"
                    title="Mês Atual"
                    @click="$emit('reset')"
                >
                    <RotateCcw class="h-4 w-4" />
                </BaseButton>
            </div>
        </div>
    </div>
</template>
