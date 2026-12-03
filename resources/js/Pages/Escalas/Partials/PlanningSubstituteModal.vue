<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { DayInfo, EscalaSlot, LineGridRow, PlanningOptions } from '@/types/planejamento-escala';
import { useForm } from '@inertiajs/vue3';
import { Calendar, UserCheck, Users } from 'lucide-vue-next';
import { computed, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    options: PlanningOptions;
    selectedSlot: { slot: EscalaSlot | null; linha: LineGridRow; dia: DayInfo } | null;
    isPeriodMode?: boolean;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const form = useForm({
    escala_id: null as number | null,
    linha_id: null as number | null,
    novo_motorista_id: '',
    monitor_id: '',
    remover_monitor: false,
    turno: 'MANHA',
    data_inicio: '',
    data_fim: '',
    motivo: '',
});

const isCreatingNewSlot = computed(() => {
    return !props.isPeriodMode && props.selectedSlot && !props.selectedSlot.slot;
});

const modalTitle = computed(() => {
    if (props.isPeriodMode) {
        return 'Substituição Operacional por Período';
    }
    if (isCreatingNewSlot.value) {
        return 'Alocar Escala Pontual';
    }
    return 'Alterar Escala (Motorista & Monitor)';
});

const driverSelectOptions = computed(() => [
    { value: '', label: 'Selecione o motorista...' },
    ...props.options.motoristas.map((m) => ({
        value: String(m.id),
        label: `${m.nome} (Cat. ${m.categoria_cnh || 'D'})`,
    })),
]);

const monitorSelectOptions = computed(() => [
    { value: '', label: 'Sem monitor alocado' },
    ...props.options.monitores.map((m) => ({
        value: String(m.id),
        label: `${m.nome} ${m.telefone ? `(${m.telefone})` : ''}`,
    })),
]);

const lineSelectOptions = computed(() => [
    { value: '', label: 'Selecione a linha...' },
    ...props.options.linhas.map((l) => ({
        value: String(l.id),
        label: l.nome,
    })),
]);

watch(
    () => props.show,
    (isOpen) => {
        if (!isOpen) return;

        form.reset();

        if (props.selectedSlot) {
            form.linha_id = props.selectedSlot.linha.id;
            form.turno = props.selectedSlot.linha.turno || 'MANHA';
            form.data_inicio = props.selectedSlot.dia.data;
            form.data_fim = props.selectedSlot.dia.data;

            if (props.selectedSlot.slot) {
                // Escala existente
                form.escala_id = props.selectedSlot.slot.id;
                form.novo_motorista_id = String(props.selectedSlot.slot.motorista_id);
                form.monitor_id = props.selectedSlot.slot.monitor_id ? String(props.selectedSlot.slot.monitor_id) : '';
                form.motivo = props.selectedSlot.slot.motivo_substituicao || 'Alteração de condutor/monitor';
            } else {
                // Slot vazio
                form.escala_id = null;
                form.novo_motorista_id = props.selectedSlot.linha.motorista_titular
                    ? String(props.selectedSlot.linha.motorista_titular.id)
                    : '';
                form.monitor_id = props.selectedSlot.linha.monitor_titular
                    ? String(props.selectedSlot.linha.monitor_titular.id)
                    : '';
                form.motivo = 'Escalação pontual de serviço';
            }
        } else {
            // Modo Período
            const today = new Date().toISOString().substring(0, 10);
            form.escala_id = null;
            form.data_inicio = today;
            form.data_fim = today;
            form.motivo = 'Afastamento / Férias do motorista titular';
        }
    }
);

const submit = () => {
    form.post(route('planejamento-escalas.substituir'), {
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
        max-width="lg"
        @close="$emit('close')"
    >
        <template #title>
            <div class="flex items-center gap-2">
                <Users class="h-5 w-5 text-amber-500" />
                <span>{{ modalTitle }}</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Informações da Escala / Rota Clicada -->
            <div
                v-if="selectedSlot && !isPeriodMode"
                class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-850 space-y-1.5"
            >
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-800 dark:text-slate-200 text-sm">
                        {{ selectedSlot.linha.nome }}
                    </span>
                    <span class="rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                        {{ selectedSlot.linha.veiculo_placa }}
                    </span>
                </div>

                <div class="text-slate-500 flex items-center gap-2">
                    <Calendar class="h-3.5 w-3.5" />
                    <span>Data: <strong>{{ selectedSlot.dia.data }}</strong> ({{ selectedSlot.dia.dia_semana }})</span>
                    <span>• Turno: <strong>{{ selectedSlot.slot ? selectedSlot.slot.turno : (selectedSlot.linha.turno || 'MANHA') }}</strong></span>
                </div>

                <div v-if="selectedSlot.slot" class="pt-1 border-t border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 grid grid-cols-2 gap-2">
                    <div>
                        <span class="text-slate-400 block text-[10px]">Motorista Atual:</span>
                        <strong class="font-semibold">{{ selectedSlot.slot.motorista_nome }}</strong>
                        <span v-if="selectedSlot.slot.is_substituto" class="text-amber-600 font-semibold ml-1">(Sub)</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px]">Monitor Atual:</span>
                        <strong class="font-semibold">{{ selectedSlot.slot.monitor_nome || 'Nenhum' }}</strong>
                    </div>
                </div>

                <div v-else class="pt-1 text-blue-600 dark:text-blue-400 font-semibold">
                    * Dia sem escala registrada no sistema. Preencha os campos abaixo para escalonar.
                </div>
            </div>

            <!-- Seleção de Linha (se modo período) -->
            <div v-if="isPeriodMode">
                <BaseSelect
                    :model-value="form.linha_id ? String(form.linha_id) : ''"
                    label="Linha / Rota *"
                    :options="lineSelectOptions"
                    :error="form.errors.linha_id"
                    required
                    @update:model-value="form.linha_id = Number($event)"
                />
            </div>

            <!-- Período de Datas (se modo período) -->
            <div v-if="isPeriodMode" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <BaseInput
                        v-model="form.data_inicio"
                        type="date"
                        label="Data Início *"
                        :error="form.errors.data_inicio"
                        required
                    />
                </div>
                <div>
                    <BaseInput
                        v-model="form.data_fim"
                        type="date"
                        label="Data Fim *"
                        :error="form.errors.data_fim"
                        required
                    />
                </div>
            </div>

            <!-- Seleção de Motorista -->
            <div>
                <BaseSelect
                    v-model="form.novo_motorista_id"
                    :label="isPeriodMode || isCreatingNewSlot ? 'Motorista *' : 'Motorista Designado *'"
                    :options="driverSelectOptions"
                    :error="form.errors.novo_motorista_id"
                    required
                />
            </div>

            <!-- Seleção de Monitor -->
            <div>
                <BaseSelect
                    v-model="form.monitor_id"
                    label="Monitor Escolar (Opcional)"
                    :options="monitorSelectOptions"
                    :error="form.errors.monitor_id"
                />
            </div>

            <!-- Motivo da Substituição / Observações -->
            <div>
                <BaseInput
                    v-model="form.motivo"
                    label="Motivo / Observações *"
                    placeholder="Ex: Escala regular, substituição por férias, atestado..."
                    :error="form.errors.motivo"
                    required
                />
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
                >
                    <UserCheck class="mr-2 h-4 w-4" />
                    {{ isCreatingNewSlot ? 'Criar Escala' : 'Salvar Alterações' }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
