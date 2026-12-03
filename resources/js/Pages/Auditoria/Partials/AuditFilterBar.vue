<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { AuditFilters, AuditOptions } from '@/types/audit';
import { Filter, RotateCcw, Search } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    filters: AuditFilters;
    options: AuditOptions;
}>();

const emit = defineEmits<{
    (e: 'update:filters', val: AuditFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const moduleOptions = computed(() => [
    { label: 'Todos os Módulos', value: '' },
    ...props.options.modules.map((m) => ({
        label: m.charAt(0).toUpperCase() + m.slice(1),
        value: m,
    })),
]);

const actionOptions = computed(() => [
    { label: 'Todas as Ações', value: '' },
    ...props.options.actions.map((a) => ({
        label: a.charAt(0).toUpperCase() + a.slice(1),
        value: a,
    })),
]);

const userOptions = computed(() => [
    { label: 'Todos os Operadores', value: '' },
    ...props.options.users.map((u) => ({
        label: `${u.name} (${u.role})`,
        value: String(u.id),
    })),
]);

const updateField = (key: keyof AuditFilters, value: any) => {
    emit('update:filters', {
        ...props.filters,
        [key]: value,
    });
};
</script>

<template>
    <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <form @submit.prevent="$emit('apply')">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <!-- 1. Busca Geral -->
                <div class="lg:col-span-2">
                    <BaseInput
                        :model-value="filters.search || ''"
                        label="Pesquisar Descrição / Operador / IP"
                        placeholder="Ex: veículo, placa, 192.168..."
                        @update:model-value="updateField('search', $event)"
                    >
                        <template #prefix>
                            <Search class="h-4 w-4 text-slate-400" />
                        </template>
                    </BaseInput>
                </div>

                <!-- 2. Módulo -->
                <div>
                    <BaseSelect
                        :model-value="filters.module || ''"
                        label="Módulo"
                        :options="moduleOptions"
                        @update:model-value="updateField('module', $event)"
                    />
                </div>

                <!-- 3. Operador -->
                <div>
                    <BaseSelect
                        :model-value="filters.user_id ? String(filters.user_id) : ''"
                        label="Operador"
                        :options="userOptions"
                        @update:model-value="updateField('user_id', $event)"
                    />
                </div>

                <!-- 4. Data Inicial -->
                <div>
                    <BaseInput
                        :model-value="filters.date_from || ''"
                        label="Data De"
                        type="date"
                        @update:model-value="updateField('date_from', $event)"
                    />
                </div>

                <!-- 5. Data Final -->
                <div>
                    <BaseInput
                        :model-value="filters.date_to || ''"
                        label="Data Até"
                        type="date"
                        @update:model-value="updateField('date_to', $event)"
                    />
                </div>
            </div>

            <!-- Botões de Ação de Filtro -->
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
                    Filtrar Eventos
                </BaseButton>
            </div>
        </form>
    </div>
</template>
