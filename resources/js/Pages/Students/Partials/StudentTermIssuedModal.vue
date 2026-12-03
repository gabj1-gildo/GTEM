<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import type { TermoEmitidoPayload } from '@/types/student';
import {
    Bus,
    Check,
    CheckCircle2,
    Copy,
    Download,
    FileCheck2,
    GraduationCap,
    KeyRound,
    Printer,
    UploadCloud,
} from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    show: boolean;
    termo: TermoEmitidoPayload | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'open-upload', termo: TermoEmitidoPayload): void;
}>();

const copied = ref(false);

const copyCode = async (code?: string | null) => {
    if (!code) return;
    try {
        await navigator.clipboard.writeText(code);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch (e) {
        console.error('Erro ao copiar código:', e);
    }
};

const printTermInline = () => {
    if (!props.termo) return;
    window.open(route('alunos.termo-pdf', { aluno: props.termo.aluno_id, inline: 1 }), '_blank');
};

const downloadTermPdf = () => {
    if (!props.termo) return;
    window.open(route('alunos.termo-pdf', props.termo.aluno_id), '_blank');
};
</script>

<template>
    <BaseModal
        :show="show"
        title="Matrícula Efetivada — Emissão do Termo Oficial"
        max-width="xl"
        @close="$emit('close')"
    >
        <div v-if="termo" class="space-y-5">
            <!-- Banner de Sucesso Institucional -->
            <div class="rounded-lg border border-teal-200 bg-gradient-to-r from-slate-900 via-slate-800 to-teal-900 p-4 text-white shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-teal-500/20 text-teal-300 ring-1 ring-teal-400/40">
                            <CheckCircle2 class="h-6 w-6" />
                        </div>
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-teal-300">
                                Prefeitura de Pirapora • SEMED • Ano Letivo {{ termo.ano_letivo }}
                            </span>
                            <h4 class="mt-0.5 text-base font-bold text-white">
                                {{ termo.aluno_nome }}
                            </h4>
                            <p class="mt-0.5 text-xs text-slate-300">
                                Responsável: <strong class="text-white">{{ termo.responsavel_nome }}</strong>
                            </p>
                        </div>
                    </div>

                    <div class="rounded-md bg-teal-600/90 px-3 py-1.5 text-right ring-1 ring-teal-400/50">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-teal-100">
                            Protocolo Oficial
                        </div>
                        <div class="font-mono text-xs font-extrabold text-white">
                            {{ termo.protocolo }}
                        </div>
                        <div v-if="termo.identificador_matricula" class="font-mono text-[11px] font-bold text-teal-200 border-t border-teal-500/50 mt-1 pt-0.5">
                            Matrícula: {{ termo.identificador_matricula }}
                        </div>
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-2 border-t border-white/10 pt-3 text-xs text-slate-200 sm:grid-cols-2">
                    <div class="flex items-center gap-1.5">
                        <GraduationCap class="h-4 w-4 text-teal-300 shrink-0" />
                        <span class="truncate">{{ termo.escola_nome }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <Bus class="h-4 w-4 text-teal-300 shrink-0" />
                        <span class="truncate">Linha: {{ termo.linha_nome }}</span>
                    </div>
                </div>
            </div>

            <!-- Instrução Operacional para o Servidor -->
            <div class="rounded-md border border-amber-200 bg-amber-50/80 p-3.5 text-xs text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200">
                <div class="flex items-start gap-2.5">
                    <FileCheck2 class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                    <div>
                        <p class="font-bold">Próximo passo obrigatório: Coleta da Assinatura do Responsável</p>
                        <p class="mt-1 leading-relaxed text-amber-800 dark:text-amber-300">
                            Imprima ou baixe agora o <strong>Termo de Solicitação e Regras de Utilização (2 páginas)</strong> e entregue ao responsável para assinatura física ou assinatura digital pelo <strong>GOV.BR</strong>. Assim que o documento for devolvido assinado, anexe-o ao prontuário do aluno.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Botões Principais de Emissão Imediata -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <button
                    type="button"
                    class="flex items-center justify-center gap-2.5 rounded-lg border-2 border-teal-600 bg-teal-600 px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500"
                    @click="printTermInline"
                >
                    <Printer class="h-5 w-5" />
                    <div class="text-left">
                        <div class="leading-tight">Imprimir Termo Agora</div>
                        <div class="text-[11px] font-normal text-teal-100">Abre visualização pronta para impressão</div>
                    </div>
                </button>

                <button
                    type="button"
                    class="flex items-center justify-center gap-2.5 rounded-lg border-2 border-slate-300 bg-white px-4 py-3.5 text-sm font-bold text-slate-800 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:hover:bg-slate-750"
                    @click="downloadTermPdf"
                >
                    <Download class="h-5 w-5 text-teal-600 dark:text-teal-400" />
                    <div class="text-left">
                        <div class="leading-tight">Baixar PDF (GOV.BR / WhatsApp)</div>
                        <div class="text-[11px] font-normal text-slate-500 dark:text-slate-400">Salva o arquivo oficial de 2 páginas</div>
                    </div>
                </button>
            </div>

            <!-- Código de Acesso Familiar à Rematrícula -->
            <div
                v-if="termo.codigo_acesso"
                class="flex items-center justify-between rounded-md border border-indigo-200 bg-indigo-50/70 px-3.5 py-2.5 text-xs dark:border-indigo-900/50 dark:bg-indigo-950/30"
            >
                <div class="flex items-center gap-2.5">
                    <KeyRound class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                    <div>
                        <span class="text-slate-600 dark:text-slate-300">Código Familiar de Rematrícula Online: </span>
                        <strong class="font-mono text-sm text-indigo-700 dark:text-indigo-300">{{ termo.codigo_acesso }}</strong>
                    </div>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded border border-indigo-300 bg-white px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 dark:border-indigo-800 dark:bg-slate-800 dark:text-indigo-300"
                    @click="copyCode(termo.codigo_acesso)"
                >
                    <component :is="copied ? Check : Copy" class="h-3.5 w-3.5" />
                    <span>{{ copied ? 'Copiado' : 'Copiar Código' }}</span>
                </button>
            </div>

            <!-- Rodapé do Modal -->
            <div class="flex flex-col-reverse items-center justify-between gap-2 border-t border-slate-200 pt-4 sm:flex-row dark:border-slate-800">
                <BaseButton
                    variant="outline"
                    size="sm"
                    @click="$emit('open-upload', termo)"
                >
                    <UploadCloud class="mr-1.5 h-4 w-4 text-teal-600" />
                    Já tenho o Termo Assinado (Anexar Agora)
                </BaseButton>

                <BaseButton
                    variant="primary"
                    size="sm"
                    @click="$emit('close')"
                >
                    Concluir e Anexar Depois
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>

