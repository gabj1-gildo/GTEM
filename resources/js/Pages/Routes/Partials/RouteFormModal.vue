<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { OptionBairro, OptionDriver, OptionEscola, OptionVehicle, RouteItem } from '@/types/route';
import { useForm } from '@inertiajs/vue3';
import { Building2, MapPin, Plus, Trash2 } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        show: boolean;
        routeData: RouteItem | null;
        anoLetivo?: number;
        veiculos: OptionVehicle[];
        motoristas: OptionDriver[];
        bairros: OptionBairro[];
        escolas: OptionEscola[];
    }>(),
    {
        anoLetivo: 2026,
    }
);

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const isEditing = computed(() => !!props.routeData);
const initialSnapshot = ref<string>('');
const selectedBairroToAdd = ref<number | ''>('');

interface FormBairroItem {
    bairro_id: number;
    sentido: 'IDA' | 'VOLTA' | 'AMBOS';
}

const form = useForm({
    nome: '',
    tipo_itinerario: 'RURAL',
    turno: 'MANHA',
    km_estimada: '',
    veiculo_id: '',
    motorista_titular_id: '',
    itinerario_fazendas_pontos: '',
    observacoes: '',
    bairros: [] as FormBairroItem[],
    escolas: [] as number[],
});

// Validação dos campos obrigatórios
const isFormComplete = computed(() => {
    return (
        form.nome.trim().length >= 3 &&
        !!form.tipo_itinerario &&
        !!form.turno &&
        Number(form.km_estimada) > 0
    );
});

// Verificação de alterações na edição
const isDirty = computed(() => {
    if (!isEditing.value) return true;
    return JSON.stringify(form.data()) !== initialSnapshot.value;
});

const canSubmit = computed(() => {
    if (form.processing) return false;
    if (isEditing.value) {
        return isFormComplete.value && isDirty.value;
    }
    return isFormComplete.value;
});

watch(
    () => props.routeData,
    (r) => {
        if (r) {
            form.nome = r.nome;
            form.tipo_itinerario = r.tipo_itinerario;
            form.turno = r.turno || 'MANHA';
            form.km_estimada = r.km_estimada ? String(r.km_estimada) : '';
            form.veiculo_id = r.veiculo ? String(r.veiculo.id) : '';
            form.motorista_titular_id = r.motorista ? String(r.motorista.id) : '';
            form.itinerario_fazendas_pontos = r.itinerario_fazendas_pontos || '';
            form.observacoes = r.observacoes || '';
            form.bairros = r.bairros ? r.bairros.map((b) => ({
                bairro_id: b.id,
                sentido: b.sentido || 'AMBOS',
            })) : [];
            form.escolas = r.escolas ? r.escolas.map((e) => e.id) : [];
        } else {
            form.reset();
            form.clearErrors();
            form.bairros = [];
            form.escolas = [];
        }
        nextTick(() => {
            initialSnapshot.value = JSON.stringify(form.data());
        });
    },
    { immediate: true }
);

const addBairro = () => {
    if (!selectedBairroToAdd.value) return;
    const exists = form.bairros.some((b) => b.bairro_id === selectedBairroToAdd.value);
    if (!exists) {
        form.bairros.push({
            bairro_id: Number(selectedBairroToAdd.value),
            sentido: 'AMBOS',
        });
    }
    selectedBairroToAdd.value = '';
};

const removeBairro = (index: number) => {
    form.bairros.splice(index, 1);
};

const setSentido = (index: number, sentido: 'IDA' | 'VOLTA' | 'AMBOS') => {
    form.bairros[index].sentido = sentido;
};

const toggleEscola = (escolaId: number) => {
    const idx = form.escolas.indexOf(escolaId);
    if (idx >= 0) {
        form.escolas.splice(idx, 1);
    } else {
        form.escolas.push(escolaId);
    }
};

const getBairroNome = (bairroId: number) => {
    const b = props.bairros.find((item) => item.id === bairroId);
    return b ? `${b.nome} (${b.tipo})` : `Bairro #${bairroId}`;
};

const submit = () => {
    if (!canSubmit.value) return;
    if (isEditing.value && props.routeData) {
        form.put(route('linhas.update', props.routeData.id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    } else {
        form.post(route('linhas.store'), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    }
};

const veiculoSelectOptions = computed(() => [
    { label: 'Selecione um Veículo...', value: '' },
    ...props.veiculos.map((v) => ({
        label: `${v.placa} - ${v.modelo} (Cap: ${v.capacidade_passageiros} lug.)`,
        value: String(v.id),
    })),
]);

const motoristaSelectOptions = computed(() => [
    { label: 'Selecione um Motorista...', value: '' },
    ...props.motoristas.map((m) => ({
        label: `${m.nome} (CNH Cat: ${m.categoria_cnh})`,
        value: String(m.id),
    })),
]);

const bairrosAvailableToAdd = computed(() => {
    return props.bairros.filter(
        (b) => !form.bairros.some((item) => item.bairro_id === b.id)
    );
});
</script>

<template>
    <BaseModal
        :show="show"
        :title="isEditing ? `Editar Rota: ${routeData?.nome}` : 'Cadastrar Nova Rota de Transporte'"
        max-width="3xl"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <!-- Badge Informativo de Ano Letivo -->
            <div class="flex items-center justify-between rounded-lg border border-indigo-100 bg-indigo-50/60 px-3.5 py-2 text-xs text-indigo-900 dark:border-indigo-900/50 dark:bg-indigo-950/40 dark:text-indigo-200">
                <div class="flex items-center gap-2">
                    <span class="font-medium">Ano Letivo de Operação:</span>
                    <span class="rounded bg-indigo-600 px-2 py-0.5 font-bold text-white shadow-xs dark:bg-indigo-500">
                        {{ routeData?.ano_letivo || anoLetivo }}
                    </span>
                </div>
                <div v-if="routeData?.linha_origem_id" class="text-indigo-700 dark:text-indigo-300">
                    Versão herdada da Rota #{{ routeData.linha_origem_id }}
                </div>
                <div v-else class="text-slate-500 dark:text-slate-400">
                    Versão independente
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Nome da Linha -->
                <div class="sm:col-span-2">
                    <BaseInput
                        v-model="form.nome"
                        label="Nome da Linha / Rota *"
                        placeholder="Ex: AARÃO REIS, BOM JESUS, PACO-PACO"
                        :error="form.errors.nome"
                        required
                    />
                </div>

                <!-- Tipo Itinerário -->
                <BaseSelect
                    v-model="form.tipo_itinerario"
                    label="Classificação do Itinerário *"
                    :options="[
                        { label: 'Zona Rural (Comunidades e Fazendas)', value: 'RURAL' },
                        { label: 'Zona Urbana (Bairros e Centro)', value: 'URBANO' },
                    ]"
                    :error="form.errors.tipo_itinerario"
                    required
                />

                <!-- Turno de Operação (Item 4) -->
                <BaseSelect
                    v-model="form.turno"
                    label="Turno de Operação *"
                    :options="[
                        { label: 'Matutino (Manhã)', value: 'MANHA' },
                        { label: 'Vespertino (Tarde)', value: 'TARDE' },
                        { label: 'Noturno (Noite)', value: 'NOITE' },
                        { label: 'Integral', value: 'INTEGRAL' },
                    ]"
                    :error="form.errors.turno"
                    required
                />

                <!-- KM Estimada -->
                <BaseInput
                    v-model="form.km_estimada"
                    label="Extensão da Rota (KM Idas e Voltas) *"
                    placeholder="Ex: 45.5"
                    type="number"
                    step="0.1"
                    :error="form.errors.km_estimada"
                    required
                />

                <!-- Veículo (com validação de conflito de turno) -->
                <div>
                    <BaseSelect
                        v-model="form.veiculo_id"
                        label="Veículo Designado"
                        :options="veiculoSelectOptions"
                        :error="form.errors.veiculo_id"
                    />
                </div>

                <!-- Motorista -->
                <div class="sm:col-span-2">
                    <BaseSelect
                        v-model="form.motorista_titular_id"
                        label="Motorista Titular"
                        :options="motoristaSelectOptions"
                        :error="form.errors.motorista_titular_id"
                    />
                </div>

                <!-- Bairros e Comunidades Atendidos (Item 1 com Sentido Ida/Volta/Ambos) -->
                <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-850">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-1.5">
                            <MapPin class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                Bairros e Comunidades Atendidos pela Linha
                            </h4>
                        </div>
                        <span class="text-[11px] text-slate-400">
                            {{ form.bairros.length }} vinculados
                        </span>
                    </div>

                    <!-- Seletor de inclusão de bairro -->
                    <div class="flex items-center gap-2 mb-3">
                        <select
                            v-model="selectedBairroToAdd"
                            class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs transition focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            <option value="">Selecione um bairro/comunidade para adicionar à rota...</option>
                            <option
                                v-for="b in bairrosAvailableToAdd"
                                :key="b.id"
                                :value="b.id"
                            >
                                {{ b.nome }} ({{ b.tipo }})
                            </option>
                        </select>
                        <BaseButton
                            type="button"
                            variant="primary"
                            size="sm"
                            :disabled="!selectedBairroToAdd"
                            @click="addBairro"
                        >
                            <Plus class="h-3.5 w-3.5 mr-1" />
                            Adicionar
                        </BaseButton>
                    </div>

                    <!-- Lista de Bairros Adicionados com Opções de Sentido -->
                    <div v-if="form.bairros.length === 0" class="rounded border border-dashed border-slate-300 p-3 text-center text-xs text-slate-400 dark:border-slate-700">
                        Nenhum bairro vinculado. Selecione acima para definir a área de atendimento da rota.
                    </div>
                    <div v-else class="space-y-1.5 max-h-44 overflow-y-auto pr-1">
                        <div
                            v-for="(item, idx) in form.bairros"
                            :key="item.bairro_id"
                            class="flex items-center justify-between rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
                        >
                            <span class="font-semibold text-slate-800 dark:text-slate-200">
                                {{ getBairroNome(item.bairro_id) }}
                            </span>

                            <div class="flex items-center gap-2">
                                <span class="text-[10px] text-slate-400 uppercase font-medium">Sentido:</span>
                                <div class="inline-flex rounded-md shadow-2xs">
                                    <button
                                        type="button"
                                        class="px-2 py-0.5 text-[11px] font-semibold rounded-l-md border transition"
                                        :class="item.sentido === 'IDA' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 text-slate-600 border-slate-300 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'"
                                        @click="setSentido(idx, 'IDA')"
                                    >
                                        Ida
                                    </button>
                                    <button
                                        type="button"
                                        class="px-2 py-0.5 text-[11px] font-semibold border-y border-r transition"
                                        :class="item.sentido === 'VOLTA' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 text-slate-600 border-slate-300 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'"
                                        @click="setSentido(idx, 'VOLTA')"
                                    >
                                        Volta
                                    </button>
                                    <button
                                        type="button"
                                        class="px-2 py-0.5 text-[11px] font-semibold rounded-r-md border-y border-r transition"
                                        :class="item.sentido === 'AMBOS' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 text-slate-600 border-slate-300 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'"
                                        @click="setSentido(idx, 'AMBOS')"
                                    >
                                        Ambos
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    class="rounded p-1 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition"
                                    title="Remover bairro"
                                    @click="removeBairro(idx)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Escolas Atendidas no Destino (Item 1) -->
                <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-850">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-1.5">
                            <Building2 class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                Escolas Atendidas no Destino
                            </h4>
                        </div>
                        <span class="text-[11px] text-slate-400">
                            {{ form.escolas.length }} selecionadas
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 max-h-40 overflow-y-auto pr-1">
                        <label
                            v-for="e in escolas"
                            :key="e.id"
                            class="flex items-center gap-2.5 rounded border p-2 text-xs transition cursor-pointer select-none"
                            :class="form.escolas.includes(e.id)
                                ? 'bg-white border-emerald-300 shadow-2xs font-semibold text-emerald-800 dark:bg-slate-900 dark:border-emerald-700 dark:text-emerald-300'
                                : 'bg-white/60 border-slate-200 text-slate-600 hover:bg-white dark:bg-slate-900/60 dark:border-slate-700 dark:text-slate-300'"
                        >
                            <input
                                type="checkbox"
                                :checked="form.escolas.includes(e.id)"
                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                @change="toggleEscola(e.id)"
                            />
                            <span class="truncate flex-1">{{ e.nome }}</span>
                            <span class="text-[10px] uppercase text-slate-400 font-normal">({{ e.rede }})</span>
                        </label>
                    </div>
                </div>

                <!-- Paradas e Fazendas -->
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Descrição das Fazendas, Comunidades e Pontos de Embarque
                    </label>
                    <textarea
                        v-model="form.itinerario_fazendas_pontos"
                        rows="2"
                        class="w-full rounded-md border border-slate-300 px-3.5 py-2 text-xs transition focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        placeholder="Ex: Fazenda Santa Cruz -> Trevo do Pacu -> Ponto Bar do João..."
                    />
                </div>

                <!-- Observações -->
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Observações Operacionais
                    </label>
                    <textarea
                        v-model="form.observacoes"
                        rows="2"
                        class="w-full rounded-md border border-slate-300 px-3.5 py-2 text-xs transition focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        placeholder="Ex: Estrada com trecho de terra difícil em período chuvoso..."
                    />
                </div>
            </div>

            <!-- Footer Compacto: Cancelar Vermelho, Salvar Verde condicionado -->
            <div class="sticky bottom-0 -mx-5 -mb-4 mt-3 flex items-center justify-between gap-2 border-t border-slate-200/80 bg-white/95 px-5 py-2.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10">
                <div class="text-[11px] text-slate-500">
                    <span v-if="!isFormComplete" class="text-amber-600 dark:text-amber-400 font-medium">
                        Preencha os campos obrigatórios (*).
                    </span>
                    <span v-else-if="isEditing && !isDirty" class="italic text-slate-400">
                        Nenhuma alteração detectada.
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <BaseButton
                        variant="danger-outline"
                        type="button"
                        size="sm"
                        @click="$emit('close')"
                    >
                        Cancelar
                    </BaseButton>

                    <BaseButton
                        variant="success"
                        type="submit"
                        size="sm"
                        :loading="form.processing"
                        :disabled="!canSubmit"
                    >
                        {{ isEditing ? 'Salvar Alterações' : 'Cadastrar Rota' }}
                    </BaseButton>
                </div>
            </div>
        </form>
    </BaseModal>
</template>
