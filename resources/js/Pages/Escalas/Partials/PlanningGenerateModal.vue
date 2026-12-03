<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { PlanningOptions } from '@/types/planejamento-escala';
import { useForm } from '@inertiajs/vue3';
import { CalendarPlus, CheckCircle2, ShieldAlert, Sparkles, UserCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    show: boolean;
    options: PlanningOptions;
    currentMes: number;
    currentAno: number;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'generated'): void;
}>();

const form = useForm({
    tipo_planejamento: 'MENSAL',
    mes: props.currentMes,
    ano: props.currentAno,
    linhas_ids: [] as number[],
    pular_finais_semana: true,
    incluir_sabados_letivos: false,
    substituir_automaticamente: true,
    monitor_modo: 'MANTER_TITULAR',
    monitor_id: '',
});

const mesOptions = computed(() => props.options.meses.map((m) => ({
    value: String(m.value),
    label: m.label,
})));

const anoOptions = computed(() => props.options.anos.map((a) => ({
    value: String(a),
    label: String(a),
})));

const tipoPlanejamentoOptions = [
    { value: 'MENSAL', label: 'Planejamento Mensal (Mês Completo)' },
    { value: 'ANUAL', label: 'Planejamento Anual (Todo o Ano Letivo)' },
];

const monitorModoOptions = [
    { value: 'MANTER_TITULAR', label: 'Manter monitor titular da rota (Recomendado)' },
    { value: 'ESPECIFICO', label: 'Definir um monitor específico para todas as rotas' },
    { value: 'SEM_MONITOR', label: 'Sem monitor (apenas condutores)' },
];

const monitorSelectOptions = computed(() => [
    { value: '', label: 'Selecione o monitor...' },
    ...props.options.monitores.map((m) => ({
        value: String(m.id),
        label: `${m.nome} ${m.telefone ? `(${m.telefone})` : ''}`,
    })),
]);

const submit = () => {
    form.post(route('planejamento-escalas.gerar'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('generated');
            emit('close');
        },
    });
};
</script>

<template>
    <BaseModal
        :show="show"
        max-width="xl"
        @close="$emit('close')"
    >
        <template #title>
            <div class="flex items-center gap-2">
                <CalendarPlus class="h-5 w-5 text-blue-600" />
                <span>Gerar Planejamento de Escalas Automatizado</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Banner Informativo da Regra -->
            <div class="rounded-lg border border-blue-100 bg-blue-50/70 p-3 text-xs text-blue-900 dark:border-blue-950 dark:bg-blue-950/30 dark:text-blue-200">
                <div class="flex items-start gap-2">
                    <Sparkles class="h-4 w-4 text-blue-600 shrink-0 mt-0.5" />
                    <div>
                        <strong class="font-bold">Escalação Inteligente GTEM:</strong>
                        <p class="mt-0.5 text-blue-800 dark:text-blue-300">
                            O sistema escala automaticamente o <strong>motorista titular</strong> de cada rota. Caso o titular esteja com a CNH vencida (RN-05), cursos pendentes ou em afastamento/férias, o sistema busca e aloca automaticamente um <strong>condutor substituto apto</strong> sem conflito de turno.
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <!-- Tipo de Planejamento -->
                <div>
                    <BaseSelect
                        v-model="form.tipo_planejamento"
                        label="Escopo do Planejamento *"
                        :options="tipoPlanejamentoOptions"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Mês (se MENSAL) -->
                    <div v-if="form.tipo_planejamento === 'MENSAL'">
                        <BaseSelect
                            :model-value="String(form.mes)"
                            label="Mês Alvo *"
                            :options="mesOptions"
                            required
                            @update:model-value="form.mes = Number($event)"
                        />
                    </div>

                    <!-- Ano -->
                    <div :class="form.tipo_planejamento === 'ANUAL' ? 'sm:col-span-2' : ''">
                        <BaseSelect
                            :model-value="String(form.ano)"
                            label="Ano Letivo *"
                            :options="anoOptions"
                            required
                            @update:model-value="form.ano = Number($event)"
                        />
                    </div>
                </div>

                <!-- Configuração de Monitor -->
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-850 space-y-3">
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-800 dark:text-slate-200">
                        <UserCheck class="h-4 w-4 text-indigo-600" />
                        <span>Alocação de Monitores Escolares</span>
                    </div>

                    <BaseSelect
                        v-model="form.monitor_modo"
                        label="Regra de Alocação de Monitor *"
                        :options="monitorModoOptions"
                        required
                    />

                    <div v-if="form.monitor_modo === 'ESPECIFICO'">
                        <BaseSelect
                            v-model="form.monitor_id"
                            label="Selecione o Monitor a Alocar *"
                            :options="monitorSelectOptions"
                            :error="form.errors.monitor_id"
                            required
                        />
                    </div>
                </div>

                <!-- Opções de Regras e Dias -->
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-850 space-y-2 text-xs">
                    <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-700 dark:text-slate-300">
                        <input
                            v-model="form.pular_finais_semana"
                            type="checkbox"
                            class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        />
                        <span>Pular finais de semana regulares (Domingos e Sábados sem serviço)</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-700 dark:text-slate-300">
                        <input
                            v-model="form.incluir_sabados_letivos"
                            type="checkbox"
                            class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        />
                        <span>Incluir Sábados Letivos no cronograma operacional</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer font-semibold text-emerald-800 dark:text-emerald-300">
                        <input
                            v-model="form.substituir_automaticamente"
                            type="checkbox"
                            class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <span>Alocar motorista substituto automaticamente se titular estiver impedido</span>
                    </label>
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
                >
                    <CalendarPlus class="mr-2 h-4 w-4" />
                    Iniciar Geração de Escalas
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
