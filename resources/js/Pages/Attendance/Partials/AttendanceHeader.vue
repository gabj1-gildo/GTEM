<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import type { AttendanceLineOption } from '@/types/attendance';
import { ArrowLeft, Bus, CheckCheck, ClipboardCheck, Info, Save, UserCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    dataChamada: string;
    linhaId: number;
    linhas: AttendanceLineOption[];
    substitutoNome?: string | null;
    saving: boolean;
}>();

defineEmits<{
    (e: 'voltar'): void;
    (e: 'mark-all-present'): void;
    (e: 'save'): void;
    (e: 'open-rule-info'): void;
}>();

const selectedLine = computed(() => props.linhas.find((l) => l.id === props.linhaId));

const formatDisplayDate = (d: string) => {
    if (!d) return '';
    const [year, month, day] = d.split('-');
    return `${day}/${month}/${year}`;
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex rounded bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                        <ClipboardCheck class="h-6 w-6" />
                    </span>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        Controle de Chamada & Frequência
                    </h1>
                </div>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Marcação de presença em tempo real e monitoramento preventivo de abandono escolar (RN-03).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <BaseButton
                    variant="outline"
                    size="sm"
                    type="button"
                    @click="$emit('open-rule-info')"
                >
                    <Info class="mr-1.5 h-4 w-4 text-indigo-500" />
                    Regra dos 15 Dias
                </BaseButton>

                <BaseButton
                    variant="outline"
                    size="sm"
                    type="button"
                    @click="$emit('mark-all-present')"
                >
                    <CheckCheck class="mr-1.5 h-4 w-4 text-emerald-600" />
                    Todos Presentes
                </BaseButton>

                <BaseButton
                    variant="primary"
                    size="sm"
                    type="button"
                    :loading="saving"
                    @click="$emit('save')"
                >
                    <Save class="mr-1.5 h-4 w-4" />
                    Salvar Chamada
                </BaseButton>
            </div>
        </div>

        <!-- Banner com Detalhes da Linha e Botão de Voltar -->
        <div class="flex flex-col gap-3 rounded-xl border border-indigo-100 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-indigo-950/50 dark:bg-slate-900">
            <div class="flex flex-wrap items-center gap-3">
                <BaseButton
                    variant="outline"
                    size="sm"
                    type="button"
                    class="border-slate-300 dark:border-slate-700"
                    @click="$emit('voltar')"
                >
                    <ArrowLeft class="mr-1.5 h-4 w-4" />
                    Trocar Rota / Voltar
                </BaseButton>

                <div class="h-5 w-px bg-slate-200 dark:bg-slate-700 hidden sm:block" />

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded bg-indigo-50 px-2 py-1 font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                        Data: {{ formatDisplayDate(dataChamada) }}
                    </span>

                    <span v-if="selectedLine" class="font-bold text-slate-800 dark:text-slate-100">
                        Linha: {{ selectedLine.nome }}
                    </span>

                    <span v-if="selectedLine?.turno" class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        {{ selectedLine.turno }}
                    </span>

                    <span v-if="selectedLine?.veiculo_placa" class="flex items-center gap-1 text-slate-500">
                        <Bus class="h-3.5 w-3.5 text-indigo-500" />
                        {{ selectedLine.veiculo_modelo }} ({{ selectedLine.veiculo_placa }})
                    </span>

                    <span v-if="substitutoNome" class="flex items-center gap-1 rounded bg-amber-50 px-2 py-0.5 font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                        <UserCheck class="h-3.5 w-3.5 text-amber-600" />
                        Substituto: {{ substitutoNome }}
                    </span>
                    <span v-else-if="selectedLine?.motorista_nome" class="flex items-center gap-1 text-slate-500">
                        <UserCheck class="h-3.5 w-3.5 text-emerald-600" />
                        Motorista: {{ selectedLine.motorista_nome }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
