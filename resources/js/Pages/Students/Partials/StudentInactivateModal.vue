<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { Student } from '@/types/student';
import { useForm } from '@inertiajs/vue3';
import { AlertCircle, AlertTriangle } from 'lucide-vue-next';
import { watch } from 'vue';

const props = defineProps<{
    show: boolean;
    student: Student | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const form = useForm({
    motivo: 'DESISTENTE',
    justificativa: '',
    excluir_cadastro: false,
});

watch(
    () => props.student,
    () => {
        form.reset();
        form.motivo = 'DESISTENTE';
        form.clearErrors();
    }
);

const motivoOptions = [
    { label: 'Desistente (Não utilizará mais o transporte)', value: 'DESISTENTE' },
    { label: 'Transferido (Mudança de escola ou endereço)', value: 'TRANSFERIDO' },
    { label: 'Cancelado por Faltas (RN-03: 15 faltas consecutivas)', value: 'CANCELADO_15_FALTAS' },
    { label: 'Inativação Geral do Cadastro', value: 'INATIVO' },
];

const submit = () => {
    if (!props.student) return;

    form.delete(route('alunos.destroy', props.student.id), {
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
        :title="student ? `Inativar Matrícula: ${student.nome}` : 'Inativar Matrícula'"
        max-width="lg"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <!-- Aviso Institucional de Liberação de Vaga (RN-01 e RN-02) -->
            <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-3.5 text-xs dark:border-amber-900/60 dark:bg-amber-950/30">
                <div class="flex items-start gap-2.5">
                    <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400 mt-0.5" />
                    <div class="space-y-1 text-slate-700 dark:text-slate-300">
                        <p class="font-bold text-slate-900 dark:text-slate-100">
                            Liberação de Vaga na Frota Escolar (RN-01 / RN-02)
                        </p>
                        <p>
                            Ao inativar ou cancelar esta matrícula, a vaga ocupada no veículo da rota
                            <strong class="font-semibold text-slate-900 dark:text-slate-100">
                                {{ student?.matricula_ativa?.linha?.nome || 'atribuída' }}
                            </strong>
                            será liberada imediatamente para atendimento do próximo aluno da Fila de Espera.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Motivo da Inativação -->
            <BaseSelect
                v-model="form.motivo"
                label="Motivo do Cancelamento / Inativação *"
                :options="motivoOptions"
                :error="form.errors.motivo"
                required
            />

            <!-- Justificativa -->
            <BaseInput
                v-model="form.justificativa"
                label="Justificativa / Observação Administrativa"
                placeholder="Ex: Responsável solicitou cancelamento por mudança de residência..."
                :error="form.errors.justificativa"
            />

            <!-- Opção de Soft-Delete -->
            <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <input
                    id="excluir_cadastro"
                    v-model="form.excluir_cadastro"
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                />
                <label for="excluir_cadastro" class="text-xs text-slate-600 dark:text-slate-400 select-none">
                    Ocultar aluno permanentemente do cadastro ativo (exclusão lógica)
                </label>
            </div>

            <!-- Botões de Ação Compacto -->
            <div class="sticky bottom-0 -mx-5 -mb-4 mt-3 flex items-center justify-end gap-2 border-t border-slate-200/80 bg-white/95 px-5 py-2.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10">
                <BaseButton
                    type="button"
                    variant="danger-outline"
                    size="sm"
                    @click="$emit('close')"
                >
                    Cancelar
                </BaseButton>

                <BaseButton
                    type="submit"
                    variant="danger"
                    size="sm"
                    :loading="form.processing"
                >
                    Confirmar Inativação
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
