<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { MaintenanceVehicleOption } from '@/types/maintenance';
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    veiculos: MaintenanceVehicleOption[];
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const form = useForm({
    veiculo_id: '',
    numero_ordem: '',
    data_servico: new Date().toISOString().substring(0, 10),
    tipo_manutencao: 'CORRETIVA',
    oficina_fornecedor: '',
    km_momento: '',
    servico_executado: '',
    valor_total: '',
    observacoes: '',
});

watch(
    () => props.show,
    (open) => {
        if (!open) {
            form.reset();
            form.clearErrors();
        }
    }
);

const veiculoSelectOptions = computed(() => [
    { label: 'Selecione um Veículo...', value: '' },
    ...props.veiculos.map((v) => ({ label: `${v.placa} - ${v.modelo}`, value: String(v.id) })),
]);

const submit = () => {
    form.post(route('manutencoes.store'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
            emit('close');
        },
    });
};
</script>

<template>
    <BaseModal
        :show="show"
        title="Lançamento de Ordem de Serviço (O.S.)"
        max-width="2xl"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Veículo -->
                <BaseSelect
                    v-model="form.veiculo_id"
                    label="Veículo Atendido *"
                    :options="veiculoSelectOptions"
                    :error="form.errors.veiculo_id"
                    required
                />

                <!-- Data do Serviço -->
                <BaseInput
                    v-model="form.data_servico"
                    label="Data do Serviço *"
                    type="date"
                    :error="form.errors.data_servico"
                    required
                />

                <!-- Número da O.S. -->
                <BaseInput
                    v-model="form.numero_ordem"
                    label="Número da O.S. / Nota Fiscal"
                    placeholder="Ex: OS-2026/042 ou NF-1920"
                    :error="form.errors.numero_ordem"
                />

                <!-- Tipo de Manutenção -->
                <BaseSelect
                    v-model="form.tipo_manutencao"
                    label="Classificação da Manutenção *"
                    :options="[
                        { label: 'Corretiva (Reparo / Conserto)', value: 'CORRETIVA' },
                        { label: 'Preventiva (Revisão Periódica)', value: 'PREVENTIVA' },
                    ]"
                    :error="form.errors.tipo_manutencao"
                    required
                />

                <!-- Oficina / Fornecedor -->
                <BaseInput
                    v-model="form.oficina_fornecedor"
                    label="Oficina / Prestador de Serviço *"
                    placeholder="Ex: FRIZZO, BORRACHARIA CENTRAL, AUTO PEÇAS SILVA"
                    :error="form.errors.oficina_fornecedor"
                    required
                />

                <!-- Odômetro no Momento (KM) -->
                <BaseInput
                    v-model="form.km_momento"
                    label="Odômetro no Momento (KM)"
                    type="number"
                    placeholder="Ex: 85000"
                    :error="form.errors.km_momento"
                />

                <!-- Valor Total (R$) -->
                <div class="sm:col-span-2">
                    <BaseInput
                        v-model="form.valor_total"
                        label="Valor Total da Manutenção (R$) *"
                        type="number"
                        step="0.01"
                        placeholder="Ex: 1250.00"
                        :error="form.errors.valor_total"
                        required
                    />
                </div>

                <!-- Descrição do Serviço e Peças -->
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Descrição do Serviço e Peças Substituídas *
                    </label>
                    <textarea
                        v-model="form.servico_executado"
                        rows="3"
                        required
                        class="w-full rounded-md border border-slate-300 px-3.5 py-2.5 text-sm transition focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        placeholder="Ex: Troca de pastilhas de freio dianteiras, alinhamento, balanceamento e substituição do pivô de direção..."
                    />
                    <span v-if="form.errors.servico_executado" class="text-xs text-rose-500">
                        {{ form.errors.servico_executado }}
                    </span>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                <BaseButton
                    variant="outline"
                    type="button"
                    @click="$emit('close')"
                >
                    Cancelar
                </BaseButton>

                <BaseButton
                    variant="primary"
                    type="submit"
                    :loading="form.processing"
                >
                    Salvar Ordem de Manutenção
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
