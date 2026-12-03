<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { RematriculaFilters } from '@/types/rematricula-admin';
import { RotateCcw, Search } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

const props = defineProps<{
    filters: RematriculaFilters;
}>();

const emit = defineEmits<{
    (e: 'update:filters', filters: RematriculaFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const form = reactive<RematriculaFilters>({
    search: props.filters.search || '',
    status: props.filters.status || '',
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
    emit('reset');
};

const isFiltered = computed(() => !!(form.search || form.status));
</script>

<template>
    <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <BaseInput
                    v-model="form.search"
                    placeholder="Buscar por protocolo (REM-2026-...), nome do responsável ou do aluno..."
                    @input="onSearchInput"
                >
                    <template #prefix>
                        <Search class="h-4 w-4 text-slate-400" />
                    </template>
                </BaseInput>
            </div>

            <div class="flex items-center gap-2">
                <BaseSelect
                    v-model="form.status"
                    class="w-full"
                    :options="[
                        { label: 'Todos os Status', value: '' },
                        { label: 'Pendentes de Análise', value: 'PENDENTE' },
                        { label: 'Homologadas', value: 'HOMOLOGADO' },
                        { label: 'Indeferidas / Recusadas', value: 'RECUSADO' },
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
