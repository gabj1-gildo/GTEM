<script setup lang="ts">
import EmptyState from '@/Components/EmptyState.vue';
import type { DayInfo, EscalaSlot, LineGridRow } from '@/types/planejamento-escala';
import { Bus, UserCheck, Users } from 'lucide-vue-next';

defineProps<{
    grade: LineGridRow[];
    diasDoMes: DayInfo[];
}>();

defineEmits<{
    (e: 'click-cell', payload: { slot: EscalaSlot; linha: LineGridRow; dia: DayInfo }): void;
    (e: 'quick-schedule', payload: { linha: LineGridRow; dia: DayInfo }): void;
}>();

const getFirstName = (name: string): string => {
    if (!name) return 'N/A';
    return name.trim().split(/\s+/)[0];
};

const getInitials = (name: string): string => {
    if (!name) return '';
    const parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
};
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="grade.length === 0" class="p-10">
            <EmptyState
                title="Nenhuma linha cadastrada"
                description="Cadastre rotas no módulo de Linhas & Itinerários para planejar as escalas."
            >
                <template #icon>
                    <Bus class="h-8 w-8 text-slate-400" />
                </template>
            </EmptyState>
        </div>

        <div v-else class="overflow-x-auto custom-scrollbar">
            <table class="w-full border-collapse text-left text-xs">
                <!-- Cabeçalho com os dias do mês -->
                <thead class="bg-slate-100/80 text-slate-700 dark:bg-slate-800/80 dark:text-slate-300 select-none">
                    <tr>
                        <!-- Coluna Fixa da Linha / Rota -->
                        <th class="sticky left-0 z-20 min-w-[220px] max-w-[240px] bg-slate-100 p-3 font-bold uppercase tracking-wider text-slate-700 dark:bg-slate-800 dark:text-slate-200 border-r border-b border-slate-200 dark:border-slate-700 shadow-xs">
                            <div class="flex items-center gap-1.5">
                                <Bus class="h-4 w-4 text-blue-600" />
                                <span>Linha / Itinerário</span>
                            </div>
                        </th>

                        <!-- Dias do Mês -->
                        <th
                            v-for="dia in diasDoMes"
                            :key="dia.data"
                            :class="[
                                'min-w-[50px] max-w-[56px] p-1.5 text-center font-semibold border-b border-r border-slate-200 dark:border-slate-700 transition',
                                dia.is_fim_semana
                                    ? 'bg-slate-200/50 text-slate-400 dark:bg-slate-850 dark:text-slate-500'
                                    : dia.is_hoje
                                    ? 'bg-blue-600 text-white font-bold'
                                    : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/60',
                            ]"
                        >
                            <div class="text-[10px] uppercase leading-tight">{{ dia.dia_semana }}</div>
                            <div class="text-sm font-bold font-mono">{{ dia.dia }}</div>
                        </th>
                    </tr>
                </thead>

                <!-- Linhas da Grade -->
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr
                        v-for="linha in grade"
                        :key="linha.id"
                        class="transition hover:bg-slate-50/50 dark:hover:bg-slate-800/20"
                    >
                        <!-- Coluna Fixa com Nome da Linha, Titular e Monitor -->
                        <td class="sticky left-0 z-10 min-w-[220px] max-w-[240px] bg-white p-2.5 border-r border-slate-200 dark:bg-slate-900 dark:border-slate-700 shadow-xs">
                            <div class="font-bold text-slate-900 dark:text-slate-100 truncate" :title="linha.nome">
                                {{ linha.nome }}
                            </div>
                            <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                <span class="rounded bg-slate-100 px-1 font-mono text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ linha.veiculo_placa }}
                                </span>
                                <span class="truncate" :title="linha.motorista_titular?.nome || 'Sem titular'">
                                    Mot: <strong>{{ linha.motorista_titular ? getFirstName(linha.motorista_titular.nome) : 'Nenhum' }}</strong>
                                </span>
                            </div>
                            <div v-if="linha.monitor_titular" class="text-[10px] text-indigo-600 dark:text-indigo-400 font-medium truncate mt-0.5">
                                Mon: {{ getFirstName(linha.monitor_titular.nome) }}
                            </div>
                        </td>

                        <!-- Célula de cada dia -->
                        <td
                            v-for="dia in diasDoMes"
                            :key="dia.data"
                            :class="[
                                'p-1 text-center border-r border-slate-100 dark:border-slate-800 align-middle transition',
                                dia.is_fim_semana ? 'bg-slate-50/70 dark:bg-slate-950/40' : '',
                            ]"
                        >
                            <!-- 1. Existe Escala Registrada -->
                            <div
                                v-if="linha.escalas_por_dia[dia.data]"
                                :class="[
                                    'group relative mx-auto flex h-11 w-full flex-col items-center justify-center rounded-md p-0.5 cursor-pointer transition shadow-2xs text-[10px]',
                                    linha.escalas_por_dia[dia.data].status === 'PENDENTE_SUBSTITUTO'
                                        ? 'bg-rose-50 text-rose-800 border border-rose-300 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800 animate-pulse'
                                        : linha.escalas_por_dia[dia.data].is_substituto
                                        ? 'bg-amber-50 text-amber-900 border border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800'
                                        : 'bg-emerald-50 text-emerald-900 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-200 dark:border-emerald-800 hover:bg-emerald-100',
                                ]"
                                :title="
                                    `${linha.escalas_por_dia[dia.data].is_substituto ? 'SUBSTITUTO' : 'TITULAR'}: ${linha.escalas_por_dia[dia.data].motorista_nome}\n` +
                                    `Monitor: ${linha.escalas_por_dia[dia.data].monitor_nome || 'Sem monitor'}\n` +
                                    `Veículo: ${linha.escalas_por_dia[dia.data].veiculo_placa}\n` +
                                    (linha.escalas_por_dia[dia.data].motivo_substituicao ? `Motivo: ${linha.escalas_por_dia[dia.data].motivo_substituicao}` : '')
                                "
                                @click="$emit('click-cell', { slot: linha.escalas_por_dia[dia.data], linha, dia })"
                            >
                                <span class="font-bold truncate max-w-[46px] leading-tight">
                                    {{ getFirstName(linha.escalas_por_dia[dia.data].motorista_nome) }}
                                </span>

                                <div class="flex items-center gap-0.5 mt-0.5">
                                    <span
                                        v-if="linha.escalas_por_dia[dia.data].is_substituto"
                                        class="rounded bg-amber-200/90 px-1 text-[8px] font-extrabold text-amber-900 dark:bg-amber-800 dark:text-amber-100"
                                    >
                                        SUB
                                    </span>
                                    <span
                                        v-else-if="linha.escalas_por_dia[dia.data].status === 'PENDENTE_SUBSTITUTO'"
                                        class="rounded bg-rose-200 px-1 text-[8px] font-extrabold text-rose-900 dark:bg-rose-800 dark:text-rose-100"
                                    >
                                        VAGO
                                    </span>
                                    <span
                                        v-else
                                        class="text-[8px] text-emerald-700/80 dark:text-emerald-300 font-mono"
                                    >
                                        {{ linha.escalas_por_dia[dia.data].veiculo_placa.split('-')[0] }}
                                    </span>

                                    <!-- Indicador de Monitor Alocado -->
                                    <span
                                        v-if="linha.escalas_por_dia[dia.data].monitor_nome"
                                        class="rounded bg-indigo-100 px-0.5 text-[8px] font-bold text-indigo-700 dark:bg-indigo-900/80 dark:text-indigo-200"
                                        :title="`Monitor: ${linha.escalas_por_dia[dia.data].monitor_nome}`"
                                    >
                                        M
                                    </span>
                                </div>
                            </div>

                            <!-- 2. Não Há Escala Registrada (Dia Útil) -->
                            <div
                                v-else-if="!dia.is_fim_semana"
                                class="h-11 w-full flex items-center justify-center rounded border border-dashed border-slate-200 dark:border-slate-800 text-slate-300 hover:border-blue-400 hover:text-blue-500 hover:bg-blue-50/50 cursor-pointer transition text-xs"
                                title="Clique para alocar motorista e monitor nesta data"
                                @click="$emit('quick-schedule', { linha, dia })"
                            >
                                <span>+</span>
                            </div>

                            <!-- 3. Final de Semana Sem Escala -->
                            <div
                                v-else
                                class="h-11 w-full flex items-center justify-center text-slate-300 dark:text-slate-700 text-[10px]"
                            >
                                <span>—</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Legenda Visual Institucional -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 p-3 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-850 dark:text-slate-400">
            <div class="flex flex-wrap items-center gap-4">
                <span class="font-bold uppercase tracking-wider text-slate-500">Legenda:</span>

                <div class="flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-full bg-emerald-500 border border-emerald-600 shadow-2xs" />
                    <span>Motorista Titular</span>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-full bg-amber-400 border border-amber-500 shadow-2xs" />
                    <span>Substituto Alocado</span>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-full bg-rose-500 border border-rose-600 shadow-2xs" />
                    <span>Pendente de Substituto</span>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="rounded bg-indigo-100 px-1 py-0.5 text-[9px] font-bold text-indigo-700 border border-indigo-200">M</span>
                    <span>Monitor Escolar Alocado</span>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-full bg-slate-300 dark:bg-slate-700" />
                    <span>Final de Semana / Sem Serviço</span>
                </div>
            </div>

            <div class="text-[11px] text-slate-400 italic">
                * Clique em qualquer escala para modificar motorista ou monitor escolar.
            </div>
        </div>
    </div>
</template>
