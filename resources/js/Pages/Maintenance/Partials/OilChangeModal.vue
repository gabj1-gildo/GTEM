<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { MaintenanceVehicleOption } from '@/types/maintenance';
import { useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bus,
    Check,
    CheckCircle2,
    Clock,
    Droplet,
    Search,
    ShieldCheck,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    veiculos: MaintenanceVehicleOption[];
    initialVehicle?: MaintenanceVehicleOption | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const { formatPlaca, formatKm } = useFormatters();

const plateSearchQuery = ref('');
const isDropdownOpen = ref(false);

const form = useForm({
    veiculo_id: '',
    data_troca: new Date().toISOString().substring(0, 10),
    km_atual: '',
    oficina_fornecedor: 'FRIZZO',
    filtro_oleo_trocado: true,
    filtro_ar_trocado: true,
    filtro_combustivel_trocado: true,
    oleo_cambio_trocado: false,
    valor_total: '450.00',
    observacoes: '',
});

const selectedVehicle = computed(() =>
    props.veiculos.find((v) => String(v.id) === String(form.veiculo_id)) || null
);

// Ordena veículos colocando primeiro os que estão com óleo vencido ou próximos da troca, e filtra pela pesquisa de placa/modelo
const filteredVeiculos = computed(() => {
    const q = plateSearchQuery.value.trim().toUpperCase();
    const qClean = q.replace(/[^A-Z0-9]/g, '');

    const list = props.veiculos.filter((v) => {
        if (!q) return true;
        const placaUpper = v.placa.toUpperCase();
        const placaClean = placaUpper.replace(/[^A-Z0-9]/g, '');
        const modeloUpper = v.modelo.toUpperCase();

        return (
            placaUpper.includes(q) ||
            (qClean.length > 0 && placaClean.includes(qClean)) ||
            modeloUpper.includes(q)
        );
    });

    return [...list].sort((a, b) => (a.saldo_km ?? 999999) - (b.saldo_km ?? 999999));
});

const selectVehicle = (v: MaintenanceVehicleOption) => {
    form.veiculo_id = String(v.id);
    form.km_atual = v.km_atual ? String(v.km_atual) : '';
    plateSearchQuery.value = `${formatPlaca(v.placa)} - ${v.modelo}`;
    isDropdownOpen.value = false;
};

const clearSelectedVehicle = () => {
    form.veiculo_id = '';
    form.km_atual = '';
    plateSearchQuery.value = '';
    isDropdownOpen.value = true;
};

watch(
    () => props.show,
    (open) => {
        if (open) {
            if (props.initialVehicle) {
                selectVehicle(props.initialVehicle);
            } else {
                form.reset();
                form.clearErrors();
                plateSearchQuery.value = '';
                isDropdownOpen.value = false;
            }
        } else {
            form.reset();
            form.clearErrors();
            plateSearchQuery.value = '';
            isDropdownOpen.value = false;
        }
    }
);

const submit = () => {
    form.post(route('manutencoes.troca-oleo'), {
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
        title="Registro Rápido: Troca de Óleo & Filtros (RN-04)"
        max-width="xl"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <!-- Aviso Explicativo da Regra RN-04 -->
            <div class="flex items-start gap-2.5 rounded-md border border-indigo-100 bg-indigo-50/70 p-3 text-xs text-indigo-900 dark:border-indigo-950/60 dark:bg-indigo-950/30 dark:text-indigo-200">
                <ShieldCheck class="h-4 w-4 text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5" />
                <p>
                    O GTEM atualizará o odômetro do veículo e recalculará automaticamente a próxima revisão para <strong>+10.000 KM</strong>, regularizando o status preventivo no painel.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Seletor de Veículo com Busca Rápida por Placa ou Modelo -->
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        Veículo que realizou a troca (Pesquise pela Placa ou selecione na lista)
                        <span class="ml-0.5 font-bold text-rose-500">*</span>
                    </label>

                    <!-- Caso já selecionado: Exibe Card do Veículo Selecionado com opção de trocar -->
                    <div
                        v-if="selectedVehicle && !isDropdownOpen"
                        class="flex items-center justify-between gap-3 rounded-md border border-indigo-300 bg-indigo-50/50 p-3 dark:border-indigo-800 dark:bg-slate-800"
                    >
                        <div class="flex flex-wrap items-center gap-2.5 min-w-0">
                            <span class="rounded border border-slate-300 bg-white px-2 py-0.5 font-mono text-xs font-black text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                {{ formatPlaca(selectedVehicle.placa) }}
                            </span>
                            <span class="text-xs font-bold text-slate-900 dark:text-white truncate">
                                {{ selectedVehicle.modelo }}
                            </span>
                            <BaseBadge
                                :variant="
                                    selectedVehicle.status_oleo === 'VENCIDO'
                                        ? 'danger'
                                        : selectedVehicle.status_oleo === 'ATENCAO'
                                        ? 'warning'
                                        : 'success'
                                "
                            >
                                {{
                                    selectedVehicle.status_oleo === 'VENCIDO'
                                        ? 'Troca Vencida'
                                        : selectedVehicle.status_oleo === 'ATENCAO'
                                        ? 'Próximo da Troca'
                                        : 'Óleo em Dia'
                                }}
                            </BaseBadge>
                            <span v-if="selectedVehicle.km_atual" class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                (Odômetro: {{ formatKm(selectedVehicle.km_atual) }})
                            </span>
                        </div>

                        <button
                            type="button"
                            class="inline-flex shrink-0 items-center gap-1 rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                            @click="clearSelectedVehicle"
                        >
                            <Search class="h-3 w-3" />
                            <span>Pesquisar outro</span>
                        </button>
                    </div>

                    <!-- Campo de Busca por Placa + Lista Filtrável -->
                    <div v-else class="relative">
                        <div class="relative">
                            <Search class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-slate-400" />
                            <input
                                v-model="plateSearchQuery"
                                type="text"
                                placeholder="Digite a placa (ex: RTA2B02) ou modelo para pesquisar..."
                                class="w-full rounded border border-slate-300 bg-white py-2.5 pl-9 pr-9 text-sm text-slate-800 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-500"
                                @focus="isDropdownOpen = true"
                                @input="isDropdownOpen = true"
                            />
                            <button
                                v-if="plateSearchQuery"
                                type="button"
                                class="absolute right-2.5 top-2.5 rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                                @click="plateSearchQuery = ''"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <!-- Lista Suspensa de Veículos Filtrados pela Placa/Modelo -->
                        <div
                            class="mt-1.5 max-h-52 overflow-y-auto rounded-md border border-slate-200 bg-white shadow-md divide-y divide-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:divide-slate-800"
                        >
                            <button
                                v-for="v in filteredVeiculos"
                                :key="v.id"
                                type="button"
                                class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-xs transition hover:bg-indigo-50/70 dark:hover:bg-slate-800"
                                @click="selectVehicle(v)"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <Bus class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                                    <span class="rounded border border-slate-300 bg-slate-50 px-1.5 py-0.5 font-mono text-[11px] font-black text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        {{ formatPlaca(v.placa) }}
                                    </span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 truncate">
                                        {{ v.modelo }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <span v-if="v.km_atual" class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ formatKm(v.km_atual) }}
                                    </span>
                                    <BaseBadge
                                        :variant="
                                            v.status_oleo === 'VENCIDO'
                                                ? 'danger'
                                                : v.status_oleo === 'ATENCAO'
                                                ? 'warning'
                                                : 'success'
                                        "
                                    >
                                        <AlertTriangle v-if="v.status_oleo === 'VENCIDO'" class="mr-1 h-3 w-3" />
                                        <Clock v-else-if="v.status_oleo === 'ATENCAO'" class="mr-1 h-3 w-3" />
                                        <CheckCircle2 v-else class="mr-1 h-3 w-3" />
                                        {{
                                            v.status_oleo === 'VENCIDO'
                                                ? 'Vencido'
                                                : v.status_oleo === 'ATENCAO'
                                                ? 'Próximo'
                                                : 'Em Dia'
                                        }}
                                    </BaseBadge>
                                </div>
                            </button>

                            <div
                                v-if="filteredVeiculos.length === 0"
                                class="px-4 py-3 text-center text-xs text-slate-500 dark:text-slate-400"
                            >
                                Nenhum veículo encontrado com a placa ou modelo "{{ plateSearchQuery }}".
                            </div>
                        </div>
                    </div>

                    <p v-if="form.errors.veiculo_id" class="mt-1 text-xs text-rose-600 dark:text-rose-400">
                        {{ form.errors.veiculo_id }}
                    </p>
                </div>

                <!-- Data da Troca -->
                <BaseInput
                    v-model="form.data_troca"
                    label="Data da Revisão *"
                    type="date"
                    :error="form.errors.data_troca"
                    required
                />

                <!-- Odômetro Atual (KM) -->
                <BaseInput
                    v-model="form.km_atual"
                    label="KM Atual no Odômetro *"
                    type="number"
                    placeholder="Ex: 120500"
                    :error="form.errors.km_atual"
                    required
                />

                <!-- Oficina Fornecedor -->
                <BaseInput
                    v-model="form.oficina_fornecedor"
                    label="Oficina / Lubrificadora *"
                    placeholder="Ex: FRIZZO, LUBRIFICANTES PIRAPORA"
                    :error="form.errors.oficina_fornecedor"
                    required
                />

                <!-- Valor Total (R$) -->
                <BaseInput
                    v-model="form.valor_total"
                    label="Valor Total (R$)"
                    type="number"
                    step="0.01"
                    placeholder="Ex: 450.00"
                    :error="form.errors.valor_total"
                />
            </div>

            <!-- Checkboxes de Filtros Trocados -->
            <div class="rounded-md border border-slate-200/80 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-850">
                <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Itens Substituídos na Revisão:
                </span>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 text-xs">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            v-model="form.filtro_oleo_trocado"
                            type="checkbox"
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="font-medium text-slate-700 dark:text-slate-200">Filtro de Óleo do Motor</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            v-model="form.filtro_ar_trocado"
                            type="checkbox"
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="font-medium text-slate-700 dark:text-slate-200">Filtro de Ar do Motor</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            v-model="form.filtro_combustivel_trocado"
                            type="checkbox"
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="font-medium text-slate-700 dark:text-slate-200">Filtro de Combustível / RACOR</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            v-model="form.oleo_cambio_trocado"
                            type="checkbox"
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="font-medium text-slate-700 dark:text-slate-200">Óleo de Câmbio / Diferencial</span>
                    </label>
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
                    :disabled="!form.veiculo_id"
                >
                    <Droplet class="mr-2 h-4 w-4" />
                    Registrar Troca (+10.000 KM)
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
