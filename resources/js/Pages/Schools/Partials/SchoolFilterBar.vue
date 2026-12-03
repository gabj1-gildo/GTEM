<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { EscolaFilters } from '@/types/escola';
import { Search, X } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    filters: EscolaFilters;
}>();

const emit = defineEmits<{
    (e: 'filter', payload: EscolaFilters): void;
    (e: 'clear'): void;
}>();

const search = ref(props.filters.search || '');
const rede = ref(props.filters.rede || '');
const status = ref(props.filters.status || '');

const handleSearch = () => {
    emit('filter', {
        search: search.value || null,
        rede: rede.value || null,
        status: status.value || null,
    });
};

const handleClear = () => {
    search.value = '';
    rede.value = '';
    status.value = '';
    emit('clear');
};
</script>

<template>
    <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div class="sm:col-span-2 relative">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Buscar por nome da escola, INEP ou endereço..."
                    class="w-full rounded-md border border-slate-300 py-2 pl-9 pr-3 text-xs transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    @keyup.enter="handleSearch"
                />
                <Search class="absolute left-3 top-2.5 h-4 w-4 text-slate-400 pointer-events-none" />
            </div>

            <div>
                <BaseSelect
                    v-model="rede"
                    label=""
                    :options="[
                        { label: 'Todas as Redes', value: '' },
                        { label: 'Municipal (SEMED)', value: 'MUNICIPAL' },
                        { label: 'Estadual (SRE)', value: 'ESTADUAL' },
                        { label: 'Federal', value: 'FEDERAL' },
                        { label: 'Privada', value: 'PRIVADA' },
                    ]"
                    @update:model-value="handleSearch"
                />
            </div>

            <div class="flex items-center gap-2">
                <BaseSelect
                    v-model="status"
                    label=""
                    class="w-full"
                    :options="[
                        { label: 'Todos os Status', value: '' },
                        { label: 'Apenas Ativas', value: 'ATIVA' },
                        { label: 'Inativas', value: 'INATIVA' },
                    ]"
                    @update:model-value="handleSearch"
                />

                <BaseButton
                    v-if="search || rede || status"
                    variant="outline"
                    size="sm"
                    class="shrink-0 p-2"
                    title="Limpar filtros"
                    @click="handleClear"
                >
                    <X class="h-4 w-4 text-slate-500" />
                </BaseButton>
            </div>
        </div>
    </div>
</template>
