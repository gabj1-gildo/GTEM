<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { Driver, EscalaItem, LinhaOption, MonitorItem, VeiculoOption } from '@/types/driver';
import { router, useForm } from '@inertiajs/vue3';
import { Calendar, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    show: boolean;
    drivers: Driver[];
    monitores: MonitorItem[];
    linhas: LinhaOption[];
    veiculos: VeiculoOption[];
    escalas: EscalaItem[];
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const { formatDate } = useFormatters();

interface EscalaFormData {
    data_escala: string;
    linha_id: string;
    turno: string;
    motorista_id: string;
    veiculo_id: string;
    monitor_id: string;
    tipo_dia: string;
    observacoes: string;
}

const form = useForm<EscalaFormData>({
    data_escala: new Date().toISOString().substring(0, 10),
    linha_id: '',
    turno: 'MANHA',
    motorista_id: '',
    veiculo_id: '',
    monitor_id: '',
    tipo_dia: 'DIA_UTIL',
    observacoes: '',
});

const linhaSelectOptions = computed(() => [
    { label: 'Selecione a linha...', value: '' },
    ...props.linhas.map((l) => ({
        label: `${l.codigo_linha} - ${l.nome}`,
        value: String(l.id),
    })),
]);

const motoristaSelectOptions = computed(() => [
    { label: 'Selecione o motorista...', value: '' },
    ...props.drivers.map((d) => ({
        label: `${d.nome} (Cat. ${d.categoria_cnh})`,
        value: String(d.id),
    })),
]);

const veiculoSelectOptions = computed(() => [
    { label: 'Selecione o veículo...', value: '' },
    ...props.veiculos.map((v) => ({
        label: `${v.placa} - ${v.modelo}`,
        value: String(v.id),
    })),
]);

const monitorSelectOptions = computed(() => [
    { label: 'Sem monitor', value: '' },
    ...props.monitores.map((m) => ({
        label: m.nome,
        value: String(m.id),
    })),
]);

const onLinhaChange = () => {
    const selected = props.linhas.find((l) => String(l.id) === String(form.linha_id));
    if (selected) {
        if (selected.motorista_titular_id) {
            form.motorista_id = String(selected.motorista_titular_id);
        }
        if (selected.veiculo_titular_id) {
            form.veiculo_id = String(selected.veiculo_titular_id);
        }
        if (selected.turno) {
            form.turno = selected.turno;
        }
    }
};

const submit = () => {
    form.transform((d) => ({
        ...d,
        data: d.data_escala,
    })).post(route('escalas.store'), {
        onSuccess: () => {
            form.reset('observacoes');
            emit('saved');
        },
    });
};

const deleteEscala = (id: number) => {
    if (confirm('Deseja cancelar esta alocação de escala?')) {
        router.delete(route('escalas.destroy', id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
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
                <Calendar class="h-5 w-5 text-indigo-600" />
                <span>Escala de Trabalho e Alocação Diária (RN-06)</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Formulário de Alocação -->
            <form @submit.prevent="submit" class="rounded-md border border-indigo-100 bg-indigo-50/40 p-4 dark:border-indigo-950/60 dark:bg-indigo-950/20">
                <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-indigo-900 dark:text-indigo-300">
                    Nova Alocação de Escala
                </h4>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <BaseInput
                            v-model="form.data_escala"
                            type="date"
                            label="Data do Serviço *"
                            :error="form.errors.data_escala"
                            required
                        />
                    </div>

                    <div>
                        <BaseSelect
                            v-model="form.linha_id"
                            label="Linha / Rota *"
                            :error="form.errors.linha_id"
                            required
                            :options="linhaSelectOptions"
                            @change="onLinhaChange"
                        />
                    </div>

                    <div>
                        <BaseSelect
                            v-model="form.turno"
                            label="Turno *"
                            :error="form.errors.turno"
                            required
                            :options="[
                                { label: 'Manhã', value: 'MANHA' },
                                { label: 'Tarde', value: 'TARDE' },
                                { label: 'Integral', value: 'INTEGRAL' },
                            ]"
                        />
                    </div>

                    <div>
                        <BaseSelect
                            v-model="form.motorista_id"
                            label="Motorista Escalado *"
                            :error="form.errors.motorista_id"
                            required
                            :options="motoristaSelectOptions"
                        />
                    </div>

                    <div>
                        <BaseSelect
                            v-model="form.veiculo_id"
                            label="Veículo Operacional *"
                            :error="form.errors.veiculo_id"
                            required
                            :options="veiculoSelectOptions"
                        />
                    </div>

                    <div>
                        <BaseSelect
                            v-model="form.monitor_id"
                            label="Monitor (Opcional)"
                            :error="form.errors.monitor_id"
                            :options="monitorSelectOptions"
                        />
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-end gap-2 border-t border-indigo-100/80 pt-3 dark:border-indigo-900/40">
                    <BaseButton
                        type="submit"
                        variant="primary"
                        class="text-xs"
                        :loading="form.processing"
                    >
                        Confirmar Escala
                    </BaseButton>
                </div>
            </form>

            <!-- Tabela de Escalas Recentes -->
            <div>
                <h4 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Escalas Registradas Recentemente
                </h4>

                <div class="max-h-64 overflow-y-auto rounded-md border border-slate-200 dark:border-slate-800">
                    <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300">
                        <thead class="border-b border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-800/50">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Data</th>
                                <th class="px-3 py-2 font-semibold">Linha</th>
                                <th class="px-3 py-2 font-semibold">Turno</th>
                                <th class="px-3 py-2 font-semibold">Motorista</th>
                                <th class="px-3 py-2 font-semibold">Veículo</th>
                                <th class="px-3 py-2 text-right font-semibold">Ação</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr
                                v-for="esc in escalas"
                                :key="esc.id"
                                class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30"
                            >
                                <td class="px-3 py-2 font-medium text-slate-900 dark:text-slate-100">
                                    {{ formatDate(esc.data) }}
                                </td>
                                <td class="px-3 py-2">
                                    {{ esc.linha?.codigo_linha || '—' }}
                                </td>
                                <td class="px-3 py-2">
                                    <BaseBadge variant="neutral">
                                        {{ esc.turno }}
                                    </BaseBadge>
                                </td>
                                <td class="px-3 py-2 font-medium">
                                    {{ esc.motorista?.nome || '—' }}
                                </td>
                                <td class="px-3 py-2">
                                    <span class="font-mono">{{ esc.veiculo?.placa || '—' }}</span>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <button
                                        type="button"
                                        class="rounded p-1 text-slate-400 hover:text-rose-600"
                                        title="Excluir alocação"
                                        @click="deleteEscala(esc.id)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="escalas.length === 0">
                                <td colspan="6" class="px-3 py-6 text-center text-slate-400">
                                    Nenhuma escala cadastrada recentemente.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end border-t border-slate-200/80 pt-3 dark:border-slate-800">
                <BaseButton
                    type="button"
                    variant="outline"
                    @click="$emit('close')"
                >
                    Fechar
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
