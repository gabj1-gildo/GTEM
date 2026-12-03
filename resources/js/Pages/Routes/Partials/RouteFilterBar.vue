<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { RouteFilters } from '@/types/route';
import { RotateCcw, Search } from 'lucide-vue-next';
import { reactive } from 'vue';

const props = defineProps<{
    filters: RouteFilters;
}>();

const emit = defineEmits<{
    (e: 'update:filters', filters: RouteFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const form = reactive<RouteFilters>({
    search: props.filters.search || '',
    tipo: props.filters.tipo || '',
    ocupacao: props.filters.ocupacao || '',
});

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
    form.tipo = '';
    form.ocupacao = '';
    emit('update:filters', { ...form });
    emit('reset');
};
</script>

<template>
    <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <!-- Busca Geral -->
            <div class="lg:col-span-2">
                <BaseInput
                    v-model="form.search"
                    placeholder="Buscar por nome da rota, motorista ou placa..."
                    @input="onSearchInput"
                >
                    <template #prefix>
                        <Search class="h-4 w-4 text-slate-400" />
                    </template>
                </BaseInput>
            </div>

            <!-- Filtro Tipo -->
            <div>
                <BaseSelect
                    v-model="form.tipo"
                    :options="[
                        { label: 'Todos os Itinerários', value: '' },
                        { label: 'Rotas Rurais', value: 'RURAL' },
                        { label: 'Rotas Urbanas', value: 'URBANO' },
                    ]"
                    @change="onChangeFilter"
                />
            </div>

            <!-- Filtro Ocupação -->
            <div>
                <BaseSelect
                    v-model="form.ocupacao"
                    :options="[
                        { label: 'Todas as Lotações', value: '' },
                        { label: 'Com Vagas Disponíveis', value: 'DISPONIVEL' },
                        { label: 'Lotadas (100% Capacidade)', value: 'LOTADA' },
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
