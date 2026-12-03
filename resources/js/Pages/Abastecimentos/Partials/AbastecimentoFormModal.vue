<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type {
    AbastecimentoDriverOption,
    AbastecimentoItem,
    AbastecimentoVehicleOption,
    FuelTypeOption,
} from '@/types/abastecimento';
import { useForm } from '@inertiajs/vue3';
import { AlertTriangle, Fuel, ShieldCheck } from 'lucide-vue-next';
import { computed, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    abastecimento: AbastecimentoItem | null;
    veiculos: AbastecimentoVehicleOption[];
    motoristas: AbastecimentoDriverOption[];
    tiposCombustivel: FuelTypeOption[];
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const isEditing = computed(() => !!props.abastecimento);

const form = useForm({
    veiculo_id: '',
    motorista_id: '',
    data_abastecimento: new Date().toISOString().substring(0, 10),
    hora_abastecimento: new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }),
    hodometro_km: '',
    tipo_combustivel: 'DIESEL_S10',
    quantidade_litros: '',
    valor_unitario: '',
    valor_total: '',
    posto_combustivel: 'Posto Beira Rio - Credenciado SEMED',
    numero_requisicao: '',
    cupom_fiscal: '',
    tanque_cheio: true,
    observacoes: '',
});

const vehicleSelectOptions = computed(() => [
    { value: '', label: 'Selecione o veículo...' },
    ...props.veiculos.map((v) => ({
        value: String(v.id),
        label: `${v.placa} - ${v.modelo} (${v.tipo}${v.capacidade_tanque ? ` • Tanque: ${v.capacidade_tanque}L` : ''})`,
    })),
]);

const selectedVehicle = computed(() => {
    return props.veiculos.find((v) => String(v.id) === String(form.veiculo_id));
});

const isExcessFuel = computed(() => {
    if (!selectedVehicle.value?.capacidade_tanque) return false;
    if (form.tipo_combustivel === 'ARLA_32') return false;
    const litros = parseFloat(String(form.quantidade_litros)) || 0;
    const maxTolerado = Math.round(selectedVehicle.value.capacidade_tanque * 1.05 * 100) / 100;
    return litros > maxTolerado;
});

const maxToleradoLitros = computed(() => {
    if (!selectedVehicle.value?.capacidade_tanque) return '0';
    return (selectedVehicle.value.capacidade_tanque * 1.05).toFixed(1);
});

const driverSelectOptions = computed(() => [
    { value: '', label: 'Nenhum motorista específico' },
    ...props.motoristas.map((m) => ({
        value: String(m.id),
        label: `${m.nome} (Cat. ${m.categoria_cnh || 'D'})`,
    })),
]);

const fuelSelectOptions = computed(() => props.tiposCombustivel);

// Recalcula valor total automaticamente quando litros ou valor unitário mudam
const recalculateTotal = () => {
    const litros = parseFloat(String(form.quantidade_litros)) || 0;
    const unitario = parseFloat(String(form.valor_unitario)) || 0;
    if (litros > 0 && unitario > 0) {
        form.valor_total = (litros * unitario).toFixed(2);
    }
};

watch(
    () => props.show,
    (isOpen) => {
        if (!isOpen) return;

        if (props.abastecimento) {
            form.veiculo_id = String(props.abastecimento.veiculo_id);
            form.motorista_id = props.abastecimento.motorista_id ? String(props.abastecimento.motorista_id) : '';
            form.data_abastecimento = props.abastecimento.data_abastecimento;
            form.hora_abastecimento = props.abastecimento.hora_abastecimento
                ? props.abastecimento.hora_abastecimento.substring(0, 5)
                : '';
            form.hodometro_km = String(props.abastecimento.hodometro_km);
            form.tipo_combustivel = props.abastecimento.tipo_combustivel;
            form.quantidade_litros = String(props.abastecimento.quantidade_litros);
            form.valor_unitario = String(props.abastecimento.valor_unitario);
            form.valor_total = String(props.abastecimento.valor_total);
            form.posto_combustivel = props.abastecimento.posto_combustivel;
            form.numero_requisicao = props.abastecimento.numero_requisicao || '';
            form.cupom_fiscal = props.abastecimento.cupom_fiscal || '';
            form.tanque_cheio = props.abastecimento.tanque_cheio;
            form.observacoes = props.abastecimento.observacoes || '';
        } else {
            form.reset();
            form.data_abastecimento = new Date().toISOString().substring(0, 10);
            form.hora_abastecimento = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
            form.posto_combustivel = 'Posto Beira Rio - Credenciado SEMED';
            form.tanque_cheio = true;
        }
    }
);

const submit = () => {
    if (isExcessFuel.value) return;

    if (isEditing.value && props.abastecimento) {
        form.put(route('abastecimentos.update', props.abastecimento.id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    } else {
        form.post(route('abastecimentos.store'), {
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
        max-width="2xl"
        @close="$emit('close')"
    >
        <template #title>
            <div class="flex items-center gap-2">
                <Fuel class="h-5 w-5 text-blue-600" />
                <span>{{ isEditing ? 'Editar Registro de Abastecimento' : 'Novo Registro de Abastecimento' }}</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Veículo -->
                <div class="sm:col-span-2">
                    <BaseSelect
                        v-model="form.veiculo_id"
                        label="Veículo da Frota *"
                        :options="vehicleSelectOptions"
                        :error="form.errors.veiculo_id"
                        required
                    />

                    <!-- Indicador de Capacidade do Tanque (Anti-Fraude) -->
                    <div
                        v-if="selectedVehicle"
                        class="mt-1.5 flex items-center justify-between rounded-md border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs dark:border-slate-800 dark:bg-slate-850"
                    >
                        <div class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                            <ShieldCheck class="h-4 w-4 text-emerald-600" />
                            <span>Capacidade Física do Tanque:</span>
                            <strong class="font-bold text-slate-900 dark:text-white">{{ selectedVehicle.capacidade_tanque || 'Não informada' }} Litros</strong>
                        </div>
                        <span v-if="selectedVehicle.capacidade_tanque" class="text-[11px] text-slate-400">
                            Tolerância máx (+5%): <strong>{{ maxToleradoLitros }} L</strong>
                        </span>
                    </div>
                </div>

                <!-- Motorista -->
                <div>
                    <BaseSelect
                        v-model="form.motorista_id"
                        label="Motorista Responsável"
                        :options="driverSelectOptions"
                        :error="form.errors.motorista_id"
                    />
                </div>

                <!-- Tipo de Combustível -->
                <div>
                    <BaseSelect
                        v-model="form.tipo_combustivel"
                        label="Combustível *"
                        :options="fuelSelectOptions"
                        :error="form.errors.tipo_combustivel"
                        required
                    />
                </div>

                <!-- Data -->
                <div>
                    <BaseInput
                        v-model="form.data_abastecimento"
                        type="date"
                        label="Data do Abastecimento *"
                        :error="form.errors.data_abastecimento"
                        required
                    />
                </div>

                <!-- Hora -->
                <div>
                    <BaseInput
                        v-model="form.hora_abastecimento"
                        type="time"
                        label="Horário"
                        :error="form.errors.hora_abastecimento"
                    />
                </div>

                <!-- Hodômetro KM -->
                <div>
                    <BaseInput
                        v-model="form.hodometro_km"
                        type="number"
                        label="Hodômetro Atual (KM) *"
                        placeholder="Ex: 124500"
                        :error="form.errors.hodometro_km"
                        required
                    />
                </div>

                <!-- Tanque Cheio -->
                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 dark:text-slate-300">
                        <input
                            v-model="form.tanque_cheio"
                            type="checkbox"
                            class="rounded border-slate-300 text-blue-600 shadow-xs focus:ring-blue-500"
                        />
                        <span>Completou o Tanque (Cálculo de KM/L)</span>
                    </label>
                </div>

                <!-- Quantidade Litros -->
                <div>
                    <BaseInput
                        v-model="form.quantidade_litros"
                        type="number"
                        step="0.01"
                        label="Quantidade (Litros) *"
                        placeholder="Ex: 85.50"
                        :error="form.errors.quantidade_litros"
                        required
                        @input="recalculateTotal"
                    />
                </div>

                <!-- Alerta Anti-Fraude se volume exceder capacidade do tanque -->
                <div
                    v-if="isExcessFuel && selectedVehicle"
                    class="sm:col-span-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200 animate-pulse"
                >
                    <div class="flex items-start gap-2">
                        <AlertTriangle class="h-4 w-4 text-rose-600 shrink-0 mt-0.5" />
                        <div>
                            <strong class="font-bold">Alerta Anti-Fraude (Volume Excede o Tanque):</strong>
                            <p class="mt-0.5">
                                A quantidade informada (<strong>{{ form.quantidade_litros }} L</strong>) excede a capacidade física do tanque do veículo (<strong>{{ selectedVehicle?.capacidade_tanque || 0 }} L</strong> + 5% bocal = {{ maxToleradoLitros }} L). Corrija o valor antes de salvar.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Valor Unitário -->
                <div>
                    <BaseInput
                        v-model="form.valor_unitario"
                        type="number"
                        step="0.001"
                        label="Preço por Litro (R$) *"
                        placeholder="Ex: 5.890"
                        :error="form.errors.valor_unitario"
                        required
                        @input="recalculateTotal"
                    />
                </div>

                <!-- Valor Total Calculado -->
                <div class="sm:col-span-2">
                    <BaseInput
                        v-model="form.valor_total"
                        type="number"
                        step="0.01"
                        label="Valor Total (R$) *"
                        placeholder="Calculado automaticamente"
                        :error="form.errors.valor_total"
                        required
                    />
                </div>

                <!-- Posto Credenciado -->
                <div class="sm:col-span-2">
                    <BaseInput
                        v-model="form.posto_combustivel"
                        type="text"
                        label="Posto / Fornecedor Credenciado *"
                        placeholder="Nome do posto ou número de contrato SEMED"
                        :error="form.errors.posto_combustivel"
                        required
                    />
                </div>

                <!-- Requisição e Cupom -->
                <div>
                    <BaseInput
                        v-model="form.numero_requisicao"
                        type="text"
                        label="Nº da Requisição SEMED"
                        placeholder="Ex: REQ-2026/089"
                        :error="form.errors.numero_requisicao"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.cupom_fiscal"
                        type="text"
                        label="Nº Cupom / Nota Fiscal"
                        placeholder="Ex: NF-e 45218"
                        :error="form.errors.cupom_fiscal"
                    />
                </div>

                <!-- Observações -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Observações Adicionais
                    </label>
                    <textarea
                        v-model="form.observacoes"
                        rows="2"
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                        placeholder="Informações de rota, deslocamento especial, etc."
                    />
                </div>
            </div>

            <!-- Rodapé de Ações -->
            <div class="flex items-center justify-end gap-3 border-t border-slate-200/80 pt-4 dark:border-slate-800">
                <BaseButton
                    type="button"
                    variant="outline"
                    @click="$emit('close')"
                >
                    Cancelar
                </BaseButton>

                <BaseButton
                    type="submit"
                    variant="primary"
                    :loading="form.processing"
                    :disabled="isExcessFuel"
                >
                    {{ isEditing ? 'Atualizar Abastecimento' : 'Salvar Abastecimento' }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
