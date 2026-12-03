<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { AnoLetivoItem } from '@/types/ano-letivo';
import { useForm } from '@inertiajs/vue3';
import { Calendar, CheckCircle2, Info } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    anoLetivo: AnoLetivoItem | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const initialSnapshot = ref<string>('');

const form = useForm({
    ano: 2027,
    nome: '',
    data_inicio: '',
    data_fim: '',
    dias_letivos: 200,
    status: 'PLANEJAMENTO',
    ativo: false,
    permite_rematricula: false,
});

// Validação dos campos obrigatórios
const isFormComplete = computed(() => {
    return (
        Number(form.ano) >= 2020 &&
        form.nome.trim().length >= 3 &&
        !!form.data_inicio &&
        !!form.data_fim &&
        !!form.status
    );
});

const isDirty = computed(() => form.isDirty);

const canSubmit = computed(() => {
    return !form.processing && isFormComplete.value;
});

watch(
    () => [props.show, props.anoLetivo],
    ([show, current]) => {
        if (!show) return;
        if (current) {
            const anoItem = current as AnoLetivoItem;
            form.ano = anoItem.ano;
            form.nome = anoItem.nome;
            form.data_inicio = anoItem.data_inicio ? String(anoItem.data_inicio).substring(0, 10) : '';
            form.data_fim = anoItem.data_fim ? String(anoItem.data_fim).substring(0, 10) : '';
            form.dias_letivos = anoItem.dias_letivos ?? 200;
            form.status = anoItem.status;
            form.ativo = Boolean(anoItem.ativo);
            form.permite_rematricula = Boolean(anoItem.permite_rematricula);
        } else {
            const nextYear = new Date().getFullYear() + 1;
            form.ano = nextYear;
            form.nome = `Ano Letivo ${nextYear}`;
            form.data_inicio = `${nextYear}-02-01`;
            form.data_fim = `${nextYear}-12-18`;
            form.dias_letivos = 200;
            form.status = 'PLANEJAMENTO';
            form.ativo = false;
            form.permite_rematricula = false;
        }
        form.clearErrors();
    },
    { immediate: true }
);

const submit = () => {
    if (!canSubmit.value) return;
    if (props.anoLetivo) {
        form.put(route('anos-letivos.update', props.anoLetivo.id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    } else {
        form.post(route('anos-letivos.store'), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    }
};
</script>

<template>
    <BaseModal
        :show="show"
        :title="anoLetivo ? `Editar: Ano Letivo ${anoLetivo.ano}` : 'Cadastrar Novo Ano Letivo'"
        max-width="lg"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <!-- Dica Informativa -->
            <div class="flex items-start gap-3 rounded-md bg-indigo-50/70 p-3 text-xs text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-900/40">
                <Info class="h-4 w-4 shrink-0 mt-0.5" />
                <p>
                    O Ano Letivo isola os cadastros de matrículas e filas de espera. Ao marcar como <strong>Ativo Oficial</strong>, ele se torna o contexto padrão de toda a SEMED.
                </p>
            </div>

            <!-- Ano & Nome -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <BaseInput
                        v-model.number="form.ano"
                        label="Ano Numérico"
                        type="number"
                        placeholder="Ex: 2027"
                        required
                        :disabled="!!anoLetivo"
                        :error="form.errors.ano"
                    />
                </div>
                <div class="sm:col-span-2">
                    <BaseInput
                        v-model="form.nome"
                        label="Nome Descritivo"
                        placeholder="Ex: Ano Letivo 2027"
                        required
                        :error="form.errors.nome"
                    />
                </div>
            </div>

            <!-- Datas de Início e Término -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <BaseInput
                        v-model="form.data_inicio"
                        label="Início das Aulas"
                        type="date"
                        required
                        :error="form.errors.data_inicio"
                    />
                </div>
                <div>
                    <BaseInput
                        v-model="form.data_fim"
                        label="Término do Ano"
                        type="date"
                        required
                        :error="form.errors.data_fim"
                    />
                </div>
            </div>

            <!-- Dias Letivos & Status -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <BaseInput
                        v-model.number="form.dias_letivos"
                        label="Dias Letivos"
                        type="number"
                        placeholder="200"
                        required
                        :error="form.errors.dias_letivos"
                    />
                </div>
                <div>
                    <BaseSelect
                        v-model="form.status"
                        label="Status Operacional"
                        :options="[
                            { label: 'Em Planejamento', value: 'PLANEJAMENTO' },
                            { label: 'Aberto / Vigente', value: 'ABERTO' },
                            { label: 'Encerrado (Histórico)', value: 'ENCERRADO' },
                        ]"
                        :error="form.errors.status"
                    />
                </div>
            </div>

            <!-- Checkboxes de Configuração -->
            <div class="space-y-3 pt-2">
                <label class="flex items-start gap-3 rounded-md border border-slate-200/80 p-3 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50 cursor-pointer">
                    <input
                        v-model="form.ativo"
                        type="checkbox"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800"
                    />
                    <div>
                        <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">
                            Definir como Ano Letivo Ativo Oficial
                        </span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                            Ao marcar esta opção, os outros anos serão desativados e as telas operacionais passarão a focar neste ano.
                        </span>
                    </div>
                </label>

                <label class="flex items-start gap-3 rounded-md border border-slate-200/80 p-3 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50 cursor-pointer">
                    <input
                        v-model="form.permite_rematricula"
                        type="checkbox"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-700 dark:bg-slate-800"
                    />
                    <div>
                        <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">
                            Habilitar Período de Rematrícula Familiar Online
                        </span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                            Permite que pais e responsáveis enviem solicitações de renovação de transporte para este ciclo.
                        </span>
                    </div>
                </label>
            </div>

            <!-- Rodapé / Ações Compacto: Cancelar Vermelho, Salvar Verde condicionado -->
            <div class="sticky bottom-0 -mx-5 -mb-4 mt-3 flex items-center justify-between gap-2 border-t border-slate-200/80 bg-white/95 px-5 py-2.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10">
                <div class="text-[11px] text-slate-500">
                    <span v-if="!isFormComplete" class="text-amber-600 dark:text-amber-400 font-medium">
                        Preencha os campos obrigatórios (*).
                    </span>
                    <span v-else-if="anoLetivo && !isDirty" class="italic text-slate-400">
                        Nenhuma alteração detectada.
                    </span>
                </div>

                <div class="flex items-center gap-2">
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
                        variant="success"
                        size="sm"
                        :loading="form.processing"
                        :disabled="!canSubmit"
                    >
                        <CheckCircle2 class="mr-1.5 h-3.5 w-3.5" />
                        {{ anoLetivo ? 'Salvar Alterações' : 'Criar Ano Letivo' }}
                    </BaseButton>
                </div>
            </div>
        </form>
    </BaseModal>
</template>
