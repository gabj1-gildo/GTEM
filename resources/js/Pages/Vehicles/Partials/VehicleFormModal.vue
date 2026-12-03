<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { Vehicle } from '@/types/vehicle';
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    vehicle: Vehicle | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const isEditing = computed(() => !!props.vehicle);
const initialSnapshot = ref<string>('');

const form = useForm({
    placa: '',
    modelo: '',
    marca: '',
    ano_fabricacao: new Date().getFullYear(),
    tipo: 'ONIBUS',
    capacidade_passageiros: 30,
    capacidade_tanque: 250,
    frota: 'PROPRIA',
    km_inicial: 0,
    km_atual: 0,
    intervalo_km_troca_oleo: 10000,
    intervalo_meses_troca_oleo: 6,
    status: 'OPERACIONAL',
    e_contas: '',
    renavam: '',
    chassi: '',
    cor: '',
    seguro_ativo: true,
    seguradora: '',
});

// Validação dos campos obrigatórios
const isFormComplete = computed(() => {
    return (
        form.placa.trim().length >= 7 &&
        form.modelo.trim().length >= 2 &&
        form.marca.trim().length >= 2 &&
        Number(form.ano_fabricacao) >= 1990 &&
        !!form.tipo &&
        Number(form.capacidade_passageiros) >= 1 &&
        Number(form.capacidade_tanque) >= 5 &&
        !!form.frota &&
        Number(form.km_inicial) >= 0 &&
        Number(form.km_atual) >= 0 &&
        Number(form.intervalo_km_troca_oleo) >= 1000 &&
        Number(form.intervalo_meses_troca_oleo) >= 1 &&
        !!form.status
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
    () => props.vehicle,
    (v) => {
        if (v) {
            form.placa = v.placa;
            form.modelo = v.modelo;
            form.marca = v.marca;
            form.ano_fabricacao = v.ano_fabricacao;
            form.tipo = v.tipo;
            form.capacidade_passageiros = v.capacidade_passageiros;
            form.capacidade_tanque = v.capacidade_tanque ?? 150;
            form.frota = v.frota;
            form.km_inicial = v.km_inicial ?? v.km_atual;
            form.km_atual = v.km_atual;
            form.intervalo_km_troca_oleo = v.intervalo_km_troca_oleo ?? 10000;
            form.intervalo_meses_troca_oleo = v.intervalo_meses_troca_oleo ?? 6;
            form.status = v.status;
            form.e_contas = v.e_contas || '';
            form.renavam = v.renavam || '';
            form.chassi = v.chassi || '';
            form.cor = v.cor || '';
            form.seguro_ativo = v.seguro_ativo;
            form.seguradora = v.seguradora || '';
        } else {
            form.reset();
            form.clearErrors();
        }
        nextTick(() => {
            initialSnapshot.value = JSON.stringify(form.data());
        });
    },
    { immediate: true }
);

const submit = () => {
    if (!canSubmit.value) return;
    if (isEditing.value && props.vehicle) {
        form.put(route('veiculos.update', props.vehicle.id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    } else {
        form.post(route('veiculos.store'), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    }
};
</script>

<template>
    <BaseModal
        :show="show"
        :title="isEditing ? `Editar Veículo: ${vehicle?.placa}` : 'Cadastrar Novo Veículo'"
        max-width="2xl"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Placa -->
                <BaseInput
                    v-model="form.placa"
                    label="Placa *"
                    placeholder="Ex: RME4F24"
                    :error="form.errors.placa"
                    required
                />

                <!-- Código E-Contas / Patrimônio -->
                <BaseInput
                    v-model="form.e_contas"
                    label="Código E-Contas (Patrimônio)"
                    placeholder="Ex: 5040 ou 1022"
                    :error="form.errors.e_contas"
                />

                <!-- Marca -->
                <BaseInput
                    v-model="form.marca"
                    label="Marca / Fabricante *"
                    placeholder="Ex: MERCEDES-BENZ, VOLKSWAGEN"
                    :error="form.errors.marca"
                    required
                />

                <!-- Modelo -->
                <BaseInput
                    v-model="form.modelo"
                    label="Modelo *"
                    placeholder="Ex: OF 1519, DUCATO"
                    :error="form.errors.modelo"
                    required
                />

                <!-- Tipo de Veículo -->
                <BaseSelect
                    v-model="form.tipo"
                    label="Tipo de Veículo *"
                    :options="[
                        { label: 'Ônibus Urbano/Rural', value: 'ONIBUS' },
                        { label: 'Micro-ônibus', value: 'MICROONIBUS' },
                        { label: 'Van / Escolar', value: 'VAN' },
                        { label: 'Passeio / Administrativo', value: 'PASSEIO' },
                        { label: 'Caminhão', value: 'CAMINHAO' },
                        { label: 'Moto', value: 'MOTO' },
                    ]"
                    :error="form.errors.tipo"
                    required
                />

                <!-- Capacidade de Passageiros -->
                <BaseInput
                    v-model.number="form.capacidade_passageiros"
                    label="Capacidade de Passageiros (Lotação) *"
                    type="number"
                    min="0"
                    max="120"
                    :error="form.errors.capacidade_passageiros"
                    required
                />

                <!-- Capacidade do Tanque de Combustível -->
                <BaseInput
                    v-model.number="form.capacidade_tanque"
                    label="Capacidade do Tanque (Litros) *"
                    type="number"
                    min="5"
                    max="1500"
                    placeholder="Ex: 250"
                    :error="form.errors.capacidade_tanque"
                    required
                />

                <!-- Ano Fabricação -->
                <BaseInput
                    v-model.number="form.ano_fabricacao"
                    label="Ano de Fabricação *"
                    type="number"
                    min="1990"
                    max="2030"
                    :error="form.errors.ano_fabricacao"
                    required
                />

                <!-- KM Inicial no Cadastro -->
                <BaseInput
                    v-model.number="form.km_inicial"
                    label="KM Inicial no Cadastro *"
                    type="number"
                    min="0"
                    placeholder="Quilometragem ao ingressar"
                    :disabled="isEditing"
                    :error="form.errors.km_inicial"
                    required
                />

                <!-- KM Atual -->
                <BaseInput
                    v-model.number="form.km_atual"
                    label="Odômetro Atual (KM) *"
                    type="number"
                    min="0"
                    :error="form.errors.km_atual"
                    required
                />

                <!-- Seção de Manutenção Preventiva (Troca de Óleo) -->
                <div class="col-span-1 sm:col-span-2 rounded-lg border border-indigo-100 bg-indigo-50/50 p-3.5 dark:border-indigo-900/40 dark:bg-indigo-950/30">
                    <div class="flex items-center gap-2 mb-2.5">
                        <span class="h-2 w-2 rounded-full bg-indigo-600 dark:bg-indigo-400" />
                        <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-900 dark:text-indigo-200">
                            Parâmetros de Manutenção Preventiva (Troca de Óleo)
                        </h4>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <BaseInput
                            v-model.number="form.intervalo_km_troca_oleo"
                            label="Intervalo por KM *"
                            type="number"
                            min="1000"
                            max="50000"
                            placeholder="Padrão: 10000 km"
                            :error="form.errors.intervalo_km_troca_oleo"
                            required
                        />
                        <BaseInput
                            v-model.number="form.intervalo_meses_troca_oleo"
                            label="Intervalo por Tempo (Meses) *"
                            type="number"
                            min="1"
                            max="36"
                            placeholder="Padrão: 6 meses"
                            :error="form.errors.intervalo_meses_troca_oleo"
                            required
                        />
                    </div>
                    <p class="mt-2 text-[11px] text-indigo-700/80 dark:text-indigo-300/80">
                        * O sistema projetará o alerta de manutenção preventiva pelo critério que vencer primeiro (km ou tempo).
                    </p>
                </div>

                <!-- Frota -->
                <BaseSelect
                    v-model="form.frota"
                    label="Origem da Frota *"
                    :options="[
                        { label: 'Frota Própria Municipal', value: 'PROPRIA' },
                        { label: 'Frota Terceirizada / Alugada', value: 'TERCEIRIZADA' },
                    ]"
                    :error="form.errors.frota"
                    required
                />

                <!-- Status Operacional -->
                <BaseSelect
                    v-model="form.status"
                    label="Situação Operacional *"
                    :options="[
                        { label: 'Operacional (Apto para rotas)', value: 'OPERACIONAL' },
                        { label: 'Em Manutenção (Oficina)', value: 'MANUTENCAO' },
                        { label: 'Inativo / Baixado', value: 'INATIVO' },
                    ]"
                    :error="form.errors.status"
                    required
                />

                <!-- Renavam -->
                <BaseInput
                    v-model="form.renavam"
                    label="Renavam"
                    placeholder="Código do Renavam"
                    :error="form.errors.renavam"
                />

                <!-- Chassi -->
                <BaseInput
                    v-model="form.chassi"
                    label="Número do Chassi"
                    placeholder="Número do Chassi"
                    :error="form.errors.chassi"
                />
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
                        {{ isEditing ? 'Salvar Alterações' : 'Cadastrar Veículo' }}
                    </BaseButton>
                </div>
            </div>
        </form>
    </BaseModal>
</template>
