<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { AlertTriangle, CheckCircle2, Clock, ShieldAlert } from 'lucide-vue-next';

defineProps<{
    show: boolean;
}>();

defineEmits<{
    (e: 'close'): void;
}>();
</script>

<template>
    <BaseModal
        :show="show"
        title="Regra de Evasão Escolar (RN-03) & Fila de Espera (RN-02)"
        max-width="lg"
        @close="$emit('close')"
    >
        <div class="space-y-4 text-xs text-slate-600 dark:text-slate-300">
            <div class="flex items-start gap-3 rounded-md border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-900/40 dark:bg-amber-950/20">
                <AlertTriangle class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" />
                <div class="space-y-1">
                    <h4 class="font-bold text-amber-800 dark:text-amber-300">
                        Como funciona o gatilho de 15 dias de ausência?
                    </h4>
                    <p class="text-amber-700 dark:text-amber-400">
                        Conforme estabelecido pela SEMED Pirapora/MG, o transporte público escolar não pode operar com assentos ociosos enquanto há estudantes na fila de espera.
                    </p>
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex items-start gap-3">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-bold shrink-0 dark:bg-emerald-950/60 dark:text-emerald-400">
                        1
                    </span>
                    <div>
                        <strong class="text-slate-900 dark:text-white">Frequência Regular (0 a 9 ausências):</strong>
                        <p class="text-slate-500">O aluno utiliza o transporte normalmente com vaga garantida no veículo.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-amber-700 font-bold shrink-0 dark:bg-amber-950/60 dark:text-amber-400">
                        2
                    </span>
                    <div>
                        <strong class="text-slate-900 dark:text-white">Alerta de Risco (10 a 14 faltas consecutivas):</strong>
                        <p class="text-slate-500">O sistema sinaliza o aluno em amarelo e emite aviso para que a equipe pedagógica entre em contato com a família.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-rose-100 text-rose-700 font-bold shrink-0 dark:bg-rose-950/60 dark:text-rose-400">
                        3
                    </span>
                    <div>
                        <strong class="text-slate-900 dark:text-white">Perda da Vaga por Evasão (15 faltas consecutivas):</strong>
                        <p class="text-slate-500">A matrícula de transporte é cancelada automaticamente. O 1º colocado da Fila de Espera Oficial (RN-02) é promovido imediatamente para ocupar o assento.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-100 text-indigo-700 font-bold shrink-0 dark:bg-indigo-950/60 dark:text-indigo-400">
                        4
                    </span>
                    <div>
                        <strong class="text-slate-900 dark:text-white">Faltas Justificadas:</strong>
                        <p class="text-slate-500">Ausências com apresentação de atestado médico ou comunicação formal não contam para o gatilho de evasão.</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                <BaseButton variant="primary" @click="$emit('close')">
                    Entendi as Regras
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
