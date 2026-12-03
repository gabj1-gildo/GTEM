<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import type { RematriculaProtocolResult } from '@/types/rematricula';
import {
    Calendar,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    Download,
    FileText,
    GraduationCap,
    PlusCircle,
    Printer,
    Search,
    ShieldCheck,
    Users,
} from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    result: RematriculaProtocolResult;
}>();

defineEmits<{
    (e: 'new-request'): void;
    (e: 'track-request'): void;
}>();

const copied = ref(false);

const copyProtocol = async () => {
    try {
        await navigator.clipboard.writeText(props.result.protocolo);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2500);
    } catch (e) {
        // Fallback
    }
};

const printReceipt = () => {
    window.print();
};

const getInitials = (name: string) => {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((n) => n[0].toUpperCase())
        .join('');
};
</script>

<template>
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900 overflow-hidden w-full max-w-full">
        <!-- Cabeçalho Corporativo do Comprovante Timbrado -->
        <div class="border-b border-slate-100 bg-slate-50/80 px-4 py-4 sm:px-8 sm:py-5 dark:border-slate-800 dark:bg-slate-850 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white font-bold shadow-xs">
                    <CheckCircle2 class="h-5 w-5 sm:h-6 sm:w-6" />
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                        Comprovante Oficial • SEMED Pirapora
                    </span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white leading-tight">
                        Rematrícula Familiar Protocolada
                    </h2>
                </div>
            </div>

            <!-- Protocolo Oficial com Cópia Rápida -->
            <div class="flex items-center justify-between w-full sm:w-auto gap-3 rounded-lg border border-slate-200 bg-white px-3.5 py-2 shadow-2xs dark:border-slate-700 dark:bg-slate-800">
                <div class="flex flex-col text-left sm:text-right">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Protocolo</span>
                    <span class="font-mono text-base font-black text-[#0F2942] dark:text-blue-400">
                        {{ result.protocolo }}
                    </span>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-2 min-w-[40px] min-h-[40px] flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-700 transition"
                    title="Copiar Protocolo"
                    @click="copyProtocol"
                >
                    <Check v-if="copied" class="h-4 w-4 text-emerald-600" />
                    <Copy v-else class="h-4 w-4" />
                </button>
            </div>
        </div>

        <div class="p-4 sm:p-8 space-y-5 sm:space-y-6">
            <!-- Dados de Emissão -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 border-b border-slate-100 pb-4 sm:pb-5 dark:border-slate-800 text-xs">
                <div>
                    <span class="text-slate-400 block uppercase tracking-wider text-[10px] font-semibold">Responsável Legal:</span>
                    <strong class="text-slate-900 dark:text-white font-bold text-sm">{{ result.responsavel_nome }}</strong>
                </div>
                <div>
                    <span class="text-slate-400 block uppercase tracking-wider text-[10px] font-semibold">Data e Horário:</span>
                    <strong class="text-slate-800 dark:text-slate-200">{{ result.data_solicitacao }}</strong>
                </div>
                <div>
                    <span class="text-slate-400 block uppercase tracking-wider text-[10px] font-semibold">Total de Estudantes:</span>
                    <strong class="text-slate-800 dark:text-slate-200">{{ result.total_filhos }} dependentes beneficiados</strong>
                </div>
            </div>

            <!-- Lista de Estudantes: Dual-View (Tabela no Desktop, Cards no Mobile) -->
            <div class="space-y-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                    <Users class="h-4 w-4 text-emerald-600" />
                    Estudantes Incluídos no Requerimento Familiar
                </h4>

                <!-- 1. Visão Mobile (sm:hidden): Cards Individuais sem Quebra de Layout -->
                <div class="sm:hidden space-y-3">
                    <div
                        v-for="(item, idx) in result.itens"
                        :key="idx"
                        class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3 dark:border-slate-800 dark:bg-slate-850"
                    >
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 font-bold text-xs text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                {{ getInitials(item.aluno_nome) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <h5 class="text-sm font-bold text-slate-900 dark:text-white truncate">
                                    {{ item.aluno_nome }}
                                </h5>
                                <span class="text-xs text-slate-500 dark:text-slate-400 block truncate">
                                    {{ item.escola_nome }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap text-xs">
                            <span class="rounded bg-slate-200/70 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                Turno {{ item.turno }}
                            </span>
                            <span class="rounded bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 border border-emerald-200/60 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800">
                                {{ item.linha_nome }}
                            </span>
                        </div>

                        <a
                            v-if="item.id"
                            :href="route('rematricula.termo-pdf', { protocolo: result.protocolo, item: item.id })"
                            target="_blank"
                            class="w-full min-h-[44px] flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-800 shadow-2xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 transition"
                        >
                            <Download class="h-4 w-4 text-emerald-600" />
                            <span>Emitir Termo de Adesão (PDF)</span>
                        </a>
                    </div>
                </div>

                <!-- 2. Visão Desktop (hidden sm:block): Tabela Executiva -->
                <div class="hidden sm:block overflow-hidden rounded-lg border border-slate-200/80 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">Estudante</th>
                                <th class="px-4 py-3">Escola</th>
                                <th class="px-4 py-3">Turno</th>
                                <th class="px-4 py-3">Linha / Rota</th>
                                <th class="px-4 py-3 text-right">Documento</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr
                                v-for="(item, idx) in result.itens"
                                :key="idx"
                                class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition"
                            >
                                <td class="px-4 py-3.5 font-bold text-slate-900 dark:text-white">
                                    {{ item.aluno_nome }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">
                                    {{ item.escola_nome }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ item.turno }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-700 dark:text-slate-300">
                                    {{ item.linha_nome }}
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a
                                        v-if="item.id"
                                        :href="route('rematricula.termo-pdf', { protocolo: result.protocolo, item: item.id })"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 rounded border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition"
                                    >
                                        <Download class="h-3 w-3 text-emerald-600" />
                                        Termo PDF
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Informações e Prazos -->
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-850 dark:text-slate-300 space-y-1.5 leading-relaxed">
                <div class="font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                    <Clock class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                    Prazos de Homologação e Início do Ano Letivo
                </div>
                <p>
                    A equipe técnica de transporte escolar da SEMED avaliará o zoneamento e a capacidade da linha em até 5 dias úteis. A situação da vaga pode ser acompanhada a qualquer momento utilizando o número do seu protocolo.
                </p>
            </div>

            <!-- Barra de Ações -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button
                    type="button"
                    class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 flex items-center gap-1 min-h-[36px]"
                    @click="$emit('new-request')"
                >
                    <PlusCircle class="h-3.5 w-3.5" />
                    Nova Solicitação
                </button>

                <div class="flex flex-col sm:flex-row items-center gap-2.5 w-full sm:w-auto">
                    <BaseButton
                        variant="outline"
                        type="button"
                        class="w-full sm:w-auto min-h-[44px] text-xs"
                        @click="printReceipt"
                    >
                        <Printer class="mr-1.5 h-4 w-4 text-slate-500" />
                        Imprimir Recibo
                    </BaseButton>

                    <BaseButton
                        variant="primary"
                        type="button"
                        class="w-full sm:w-auto min-h-[44px] text-xs font-bold"
                        @click="$emit('track-request')"
                    >
                        <Search class="mr-1.5 h-4 w-4" />
                        Acompanhar Situação da Vaga
                    </BaseButton>
                </div>
            </div>
        </div>
    </div>
</template>
