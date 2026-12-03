<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { AnoLetivoOption, EscolaOption, LinhaOption, StudentFilters } from '@/types/student';
import { usePage } from '@inertiajs/vue3';
import { RotateCcw, Search } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';

const page = usePage<any>();
const canManageStudents = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});

const props = defineProps<{
    filters: StudentFilters;
    linhas: LinhaOption[];
    escolas: EscolaOption[];
    anosLetivos?: AnoLetivoOption[];
}>();

const emit = defineEmits<{
    (e: 'update:filters', filters: StudentFilters): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

const form = reactive<StudentFilters>({
    search: props.filters.search || '',
    ano_letivo: props.filters.ano_letivo !== undefined && props.filters.ano_letivo !== null ? String(props.filters.ano_letivo) : '',
    linha_id: props.filters.linha_id || '',
    escola_id: props.filters.escola_id || '',
    status: props.filters.status || '',
    status_termo: props.filters.status_termo || '',
    zona: props.filters.zona || '',
});

watch(
    () => props.filters,
    (newFilters) => {
        form.search = newFilters.search || '';
        form.ano_letivo = newFilters.ano_letivo !== undefined && newFilters.ano_letivo !== null ? String(newFilters.ano_letivo) : '';
        form.linha_id = newFilters.linha_id || '';
        form.escola_id = newFilters.escola_id || '';
        form.status = newFilters.status || '';
        form.status_termo = newFilters.status_termo || '';
        form.zona = newFilters.zona || '';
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
    const anoAtivo = props.anosLetivos?.find((a) => a.ativo)?.ano;
    form.ano_letivo = anoAtivo ? String(anoAtivo) : '';
    form.linha_id = '';
    form.escola_id = '';
    form.status = '';
    form.status_termo = '';
    form.zona = '';
    emit('update:filters', { ...form });
    emit('reset');
};

const anoLetivoOptions = computed(() => {
    const base = (props.anosLetivos || []).map((a) => ({
        label: `Ano Letivo ${a.ano} ${a.ativo ? '(Ativo)' : (a.status === 'PLANEJAMENTO' ? '(Planej.)' : '(Hist.)')}`,
        value: String(a.ano),
    }));
    if (canManageStudents.value) {
        base.push({ label: 'Todos os Anos (Histórico Geral)', value: 'TODOS' });
    }
    return base;
});

const linhaOptions = computed(() => [
    { label: 'Todas as Linhas', value: '' },
    ...props.linhas.map((l) => ({ label: `${l.nome} (${l.tipo_itinerario})`, value: String(l.id) })),
]);

const escolaOptions = computed(() => [
    { label: 'Todas as Escolas', value: '' },
    ...props.escolas.map((e) => ({ label: e.nome, value: String(e.id) })),
]);
</script>

<template>
    <div class="rounded-md border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-4"
            :class="canManageStudents ? 'lg:grid-cols-8' : 'lg:grid-cols-7'"
        >
            <!-- Busca Geral -->
            <div class="lg:col-span-2">
                <BaseInput
                    v-model="form.search"
                    :placeholder="canManageStudents ? 'Buscar por nome, CPF ou responsável...' : 'Buscar por passageiro, responsável ou comunidade...'"
                    @input="onSearchInput"
                >
                    <template #prefix>
                        <Search class="h-4 w-4 text-slate-400" />
                    </template>
                </BaseInput>
            </div>

            <!-- Filtro Ano Letivo -->
            <div>
                <BaseSelect
                    v-model="form.ano_letivo"
                    :options="anoLetivoOptions"
                    @change="onChangeFilter"
                />
            </div>

            <!-- Filtro Linha -->
            <div>
                <BaseSelect
                    v-model="form.linha_id"
                    :options="linhaOptions"
                    @change="onChangeFilter"
                />
            </div>

            <!-- Filtro Escola -->
            <div>
                <BaseSelect
                    v-model="form.escola_id"
                    :options="escolaOptions"
                    @change="onChangeFilter"
                />
            </div>

            <!-- Filtro Status -->
            <div>
                <BaseSelect
                    v-model="form.status"
                    :options="[
                        { label: 'Todos os Status', value: '' },
                        { label: 'Ativo (Com Vaga)', value: 'ATIVO' },
                        { label: 'Fila de Espera', value: 'EM_ESPERA' },
                        { label: 'Transferido', value: 'TRANSFERIDO' },
                        { label: 'Desistente', value: 'DESISTENTE' },
                        { label: 'Cancelado (15 Faltas)', value: 'CANCELADO_15_FALTAS' },
                    ]"
                    @change="onChangeFilter"
                />
            </div>

            <!-- Filtro Termo Assinado (Exclusivo Secretaria) -->
            <div v-if="canManageStudents">
                <BaseSelect
                    v-model="form.status_termo"
                    :options="[
                        { label: 'Todos os Termos', value: '' },
                        { label: 'Termo Assinado', value: 'ASSINADO' },
                        { label: 'Assinatura Pendente', value: 'PENDENTE' },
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
