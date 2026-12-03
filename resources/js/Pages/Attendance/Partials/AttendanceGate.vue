<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type {
    AttendanceDriverOption,
    AttendanceLineOption,
    AttendanceSchoolOption,
} from '@/types/attendance';
import {
    AlertCircle,
    Bus,
    Calendar,
    ClipboardCheck,
    Filter,
    Info,
    Play,
    School,
    Search,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    dataChamada: string;
    linhaId: number | null;
    linhas: AttendanceLineOption[];
    motoristas: AttendanceDriverOption[];
    escolas?: AttendanceSchoolOption[];
}>();

const emit = defineEmits<{
    (e: 'update:dataChamada', val: string): void;
    (e: 'update:linhaId', val: number): void;
    (e: 'iniciar', payload: { data: string; linhaId: number; motoristaSubstitutoId: number | null }): void;
    (e: 'open-rule-info'): void;
}>();

const selectedLineId = ref<number | null>(props.linhaId || (props.linhas.length > 0 ? props.linhas[0].id : null));
const selectedDate = ref<string>(props.dataChamada);
const motoristaSubstitutoId = ref<number | null>(null);

// Filtros do Gate
const filterSchoolId = ref<string>('');
const lineSearch = ref<string>('');

watch(
    () => props.linhaId,
    (val) => {
        if (val) selectedLineId.value = val;
    }
);

// Linhas filtradas por Escola e/ou Busca textual
const filteredLines = computed(() => {
    return props.linhas.filter((l) => {
        // Filtro por escola
        if (filterSchoolId.value) {
            const schId = Number(filterSchoolId.value);
            if (!l.escolas_ids || !l.escolas_ids.includes(schId)) {
                return false;
            }
        }

        // Filtro por busca textual
        if (lineSearch.value.trim()) {
            const q = lineSearch.value.toLowerCase();
            const matchNome = l.nome.toLowerCase().includes(q);
            const matchItin = l.tipo_itinerario.toLowerCase().includes(q);
            const matchTurno = l.turno ? l.turno.toLowerCase().includes(q) : false;
            if (!matchNome && !matchItin && !matchTurno) return false;
        }

        return true;
    });
});

// Atualiza a linha selecionada se a atual sair do filtro
watch(filteredLines, (newList) => {
    if (newList.length > 0) {
        const stillInList = newList.some((l) => l.id === selectedLineId.value);
        if (!stillInList) {
            selectedLineId.value = newList[0].id;
            emit('update:linhaId', newList[0].id);
        }
    }
});

const selectedLine = computed(() => {
    return props.linhas.find((l) => l.id === selectedLineId.value) || null;
});

const lineSelectOptions = computed(() =>
    filteredLines.value.map((l) => ({
        label: `${l.nome} (${l.turno || 'Geral'}) - ${l.tipo_itinerario} [${l.total_alunos} alunos]`,
        value: String(l.id),
    }))
);

const schoolFilterOptions = computed(() => [
    { label: '-- Todas as Escolas Atendidas --', value: '' },
    ...(props.escolas || []).map((e) => ({
        label: e.nome,
        value: String(e.id),
    })),
]);

const driverSelectOptions = computed(() => [
    { label: '-- Manter Motorista Titular da Linha --', value: '' },
    ...props.motoristas.map((m) => ({
        label: `${m.nome} (CNH Cat. ${m.categoria_cnh})`,
        value: String(m.id),
    })),
]);

const substituteDriver = computed(() => {
    if (!motoristaSubstitutoId.value) return null;
    return props.motoristas.find((m) => m.id === motoristaSubstitutoId.value) || null;
});

const handleIniciar = () => {
    if (!selectedLineId.value) return;
    emit('iniciar', {
        data: selectedDate.value,
        linhaId: selectedLineId.value,
        motoristaSubstitutoId: motoristaSubstitutoId.value,
    });
};
</script>

<template>
    <div class="mx-auto max-w-3xl space-y-6">
        <!-- Cabeçalho Informativo -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <span class="inline-flex rounded-lg bg-indigo-50 p-2.5 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                        <ClipboardCheck class="h-6 w-6" />
                    </span>
                    <div>
                        <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                            Iniciar Controle de Frequência Diária
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Selecione a linha de transporte e a data da viagem para carregar a lista nominal de chamada dos estudantes.
                        </p>
                    </div>
                </div>

                <BaseButton
                    variant="outline"
                    size="sm"
                    type="button"
                    @click="$emit('open-rule-info')"
                >
                    <Info class="mr-1.5 h-4 w-4 text-indigo-500" />
                    Regra RN-03
                </BaseButton>
            </div>

            <!-- Filtros Opcionais para Localizar Linhas por Escola ou Busca -->
            <div class="mt-4 rounded-lg border border-slate-100 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    <Filter class="h-3.5 w-3.5 text-indigo-500" />
                    <span>Filtro de Rotas (Localizar por Escola ou Nome)</span>
                </div>

                <div class="mt-2 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <!-- Filtrar por Escola Atendida -->
                    <div>
                        <BaseSelect
                            :model-value="filterSchoolId"
                            label="Filtrar por Escola Atendida"
                            :options="schoolFilterOptions"
                            @update:model-value="filterSchoolId = String($event)"
                        />
                    </div>

                    <!-- Busca Textual de Rota -->
                    <div>
                        <BaseInput
                            v-model="lineSearch"
                            label="Buscar Linha por Nome ou Turno"
                            placeholder="Ex: Rota 03, Noturno, Rural..."
                        />
                    </div>
                </div>

                <div v-if="filterSchoolId || lineSearch" class="mt-2 flex items-center justify-between text-xs text-slate-500">
                    <span>
                        Encontradas <strong>{{ filteredLines.length }}</strong> de <strong>{{ linhas.length }}</strong> linhas
                    </span>
                    <button
                        type="button"
                        class="text-indigo-600 hover:underline dark:text-indigo-400"
                        @click="
                            filterSchoolId = '';
                            lineSearch = '';
                        "
                    >
                        Limpar filtro de rotas
                    </button>
                </div>
            </div>

            <!-- Formulário de Seleção Inicial da Chamada -->
            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <BaseInput
                        v-model="selectedDate"
                        label="Data da Viagem *"
                        type="date"
                        @update:model-value="$emit('update:dataChamada', String($event))"
                    />
                </div>

                <div class="sm:col-span-2">
                    <BaseSelect
                        :model-value="selectedLineId ? String(selectedLineId) : ''"
                        label="Linha / Rota de Transporte *"
                        :options="lineSelectOptions"
                        placeholder="Selecione uma rota para iniciar..."
                        @update:model-value="
                            selectedLineId = Number($event);
                            $emit('update:linhaId', Number($event));
                        "
                    />
                </div>
            </div>

            <!-- Dados da Rota Selecionada -->
            <div v-if="selectedLine" class="mt-5 space-y-4 rounded-lg border border-slate-100 bg-slate-50/70 p-4 dark:border-slate-800/80 dark:bg-slate-800/40">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Composição da Rota Operacional
                </h3>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <!-- Veículo -->
                    <div class="rounded-md border border-slate-200/80 bg-white p-3 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <Bus class="h-3.5 w-3.5 text-indigo-500" />
                            <span>Veículo Alocado</span>
                        </div>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">
                            {{ selectedLine.veiculo_placa || 'Sem placa' }}
                        </p>
                        <p class="text-xs text-slate-500">
                            {{ selectedLine.veiculo_modelo || 'Veículo não vinculado' }}
                        </p>
                    </div>

                    <!-- Motorista Titular -->
                    <div class="rounded-md border border-slate-200/80 bg-white p-3 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <UserCheck class="h-3.5 w-3.5 text-emerald-600" />
                            <span>Motorista Titular</span>
                        </div>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">
                            {{ selectedLine.motorista_nome || 'Nenhum titular' }}
                        </p>
                        <p class="text-xs text-slate-500">
                            {{ selectedLine.turno ? `Turno: ${selectedLine.turno}` : selectedLine.tipo_itinerario }}
                        </p>
                    </div>

                    <!-- Alunos Matriculados -->
                    <div class="rounded-md border border-slate-200/80 bg-white p-3 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <Users class="h-3.5 w-3.5 text-blue-500" />
                            <span>Passageiros Ativos</span>
                        </div>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">
                            {{ selectedLine.total_alunos }} estudantes
                        </p>
                        <p class="text-xs text-slate-500">
                            Matrículas ativas nesta linha
                        </p>
                    </div>
                </div>

                <!-- Motorista Substituto (Opcional) -->
                <div class="border-t border-slate-200/80 pt-3 dark:border-slate-700">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Motorista Substituto / Folga Pontual (Opcional)
                    </label>
                    <p class="mb-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Caso o motorista titular tenha faltado ou esteja em escala de folga hoje, selecione o substituto pontual:
                    </p>
                    <BaseSelect
                        :model-value="motoristaSubstitutoId ? String(motoristaSubstitutoId) : ''"
                        :options="driverSelectOptions"
                        @update:model-value="motoristaSubstitutoId = $event ? Number($event) : null"
                    />

                    <div v-if="substituteDriver" class="mt-2.5 flex items-center gap-2 rounded-md bg-amber-50 p-2.5 text-xs text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                        <AlertCircle class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                        <span>
                            A chamada de hoje será conduzida pelo motorista substituto <strong>{{ substituteDriver.nome }}</strong> (CNH: {{ substituteDriver.cnh }}).
                        </span>
                    </div>
                </div>
            </div>

            <!-- Botão Iniciar Chamada -->
            <div class="mt-6 flex items-center justify-end">
                <BaseButton
                    variant="primary"
                    size="md"
                    type="button"
                    :disabled="!selectedLineId || filteredLines.length === 0"
                    class="w-full sm:w-auto"
                    @click="handleIniciar"
                >
                    <Play class="mr-2 h-4 w-4 fill-current" />
                    Iniciar Chamada da Rota
                </BaseButton>
            </div>
        </div>
    </div>
</template>
