<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { Student } from '@/types/student';
import { useForm, usePage } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Clock,
    Download,
    ExternalLink,
    FileCheck2,
    FileText,
    Printer,
    UploadCloud,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    student: Student | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'uploaded'): void;
}>();

const { formatDate } = useFormatters();
const page = usePage<any>();
const canManageStudents = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});
const fileInput = ref<HTMLInputElement | null>(null);
const selectedFileName = ref<string>('');

const form = useForm<{
    termo_assinado: File | null;
    matricula_id: number | null;
}>({
    termo_assinado: null,
    matricula_id: null,
});

const matriculaAtiva = computed(() => {
    if (!props.student) return null;
    return props.student.matricula_ativa || props.student.matriculas_transporte?.[0] || null;
});

const isSigned = computed(() => Boolean(matriculaAtiva.value?.termo_assinado_path));

watch(
    () => props.show,
    (open) => {
        if (open) {
            form.reset();
            form.clearErrors();
            selectedFileName.value = '';
            form.matricula_id = matriculaAtiva.value?.id ?? null;
        }
    }
);

const onFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] || null;
    form.termo_assinado = file;
    selectedFileName.value = file ? `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)` : '';
};

const submitUpload = () => {
    if (!props.student || !form.termo_assinado) return;

    form.matricula_id = matriculaAtiva.value?.id ?? null;

    form.post(route('alunos.termo-assinado.store', props.student.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            emit('uploaded');
            emit('close');
        },
    });
};

const printBlankTerm = () => {
    if (!props.student) return;
    window.open(route('alunos.termo-pdf', { aluno: props.student.id, inline: 1 }), '_blank');
};

const downloadBlankTerm = () => {
    if (!props.student) return;
    window.open(route('alunos.termo-pdf', props.student.id), '_blank');
};

const viewSignedDocument = () => {
    if (!props.student) return;
    const params = matriculaAtiva.value?.id ? { matricula_id: matriculaAtiva.value.id } : {};
    window.open(route('alunos.termo-assinado.show', { aluno: props.student.id, ...params }), '_blank');
};
</script>

<template>
    <BaseModal
        :show="show"
        :title="student ? `Termo de Matrícula — ${student.nome}` : 'Termo de Matrícula'"
        max-width="lg"
        @close="$emit('close')"
    >
        <div v-if="student" class="space-y-5">
            <!-- Resumo do Aluno e Status Atual do Termo -->
            <div class="flex flex-col justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center dark:border-slate-800 dark:bg-slate-850">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Ano Letivo {{ matriculaAtiva?.ano_letivo || 2026 }} • Termo nº {{ matriculaAtiva?.numero_termo_anual || '001/2026' }}
                    </div>
                    <h4 class="mt-0.5 text-sm font-bold text-slate-900 dark:text-white">
                        {{ student.nome }}
                    </h4>
                    <div class="text-xs text-slate-500">
                        Responsável: {{ student.responsavel?.nome || 'Não informado' }}
                    </div>
                </div>

                <div>
                    <BaseBadge :variant="isSigned ? 'success' : 'warning'">
                        <CheckCircle2 v-if="isSigned" class="mr-1 h-3.5 w-3.5" />
                        <Clock v-else class="mr-1 h-3.5 w-3.5" />
                        {{ isSigned ? 'Termo Assinado Anexado' : 'Aguardando Assinatura' }}
                    </BaseBadge>
                </div>
            </div>

            <!-- Card de Termo Já Assinado (se existir) -->
            <div
                v-if="isSigned"
                class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-900/50 dark:bg-emerald-950/20"
            >
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div class="flex items-start gap-2.5">
                        <FileCheck2 class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <div class="text-xs">
                            <p class="font-bold text-emerald-900 dark:text-emerald-200">
                                Documento assinado consta no prontuário
                            </p>
                            <p v-if="matriculaAtiva?.termo_assinado_em" class="mt-0.5 text-emerald-700 dark:text-emerald-300">
                                Recebido em {{ formatDate(matriculaAtiva.termo_assinado_em) }}
                                <span v-if="matriculaAtiva?.termo_recebido_por?.name">
                                    por <strong>{{ matriculaAtiva.termo_recebido_por.name }}</strong>
                                </span>
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700"
                        @click="viewSignedDocument"
                    >
                        <ExternalLink class="h-3.5 w-3.5" />
                        Visualizar Termo Assinado
                    </button>
                </div>
            </div>

            <!-- Emissão / Reemissão da Via Oficial em Branco (2 Páginas) -->
            <div class="rounded-lg border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-2.5 flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        1. Via Oficial para Assinatura (Padrão Pirapora 2 Páginas)
                    </span>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                        @click="printBlankTerm"
                    >
                        <Printer class="h-4 w-4 text-teal-600" />
                        Imprimir Termo (2 Páginas)
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                        @click="downloadBlankTerm"
                    >
                        <Download class="h-4 w-4 text-indigo-600" />
                        Baixar PDF (Para GOV.BR)
                    </button>
                </div>
            </div>

            <!-- Área de Upload do Termo Assinado Digitalizado ou GOV.BR -->
            <form v-if="canManageStudents" class="space-y-4" @submit.prevent="submitUpload">
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        2. {{ isSigned ? 'Substituir Arquivo do Termo Assinado' : 'Anexar Termo Assinado (Digitalizado ou GOV.BR)' }}
                    </label>

                    <div
                        class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-300 bg-slate-50/70 p-6 text-center transition hover:border-teal-500 hover:bg-teal-50/30 dark:border-slate-700 dark:bg-slate-800/40"
                        @click="fileInput?.click()"
                    >
                        <input
                            ref="fileInput"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="hidden"
                            @change="onFileChange"
                        />
                        <UploadCloud class="h-8 w-8 text-teal-600 dark:text-teal-400" />
                        <p class="mt-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <span v-if="selectedFileName" class="text-teal-700 dark:text-teal-300">{{ selectedFileName }}</span>
                            <span v-else>Clique para selecionar o PDF assinado no GOV.BR ou a foto/scan do termo assinado</span>
                        </p>
                        <p class="mt-1 text-[11px] text-slate-400">
                            Formatos aceitos: PDF, JPG, PNG ou WEBP (Máx. 10 MB)
                        </p>
                    </div>

                    <p v-if="form.errors.termo_assinado" class="mt-1.5 text-xs font-medium text-rose-600">
                        {{ form.errors.termo_assinado }}
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
                    <BaseButton
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="$emit('close')"
                    >
                        Cancelar
                    </BaseButton>
                    <BaseButton
                        type="submit"
                        variant="primary"
                        size="sm"
                        :disabled="!form.termo_assinado || form.processing"
                    >
                        <UploadCloud class="mr-1.5 h-4 w-4" />
                        {{ form.processing ? 'Enviando arquivo...' : 'Salvar Termo Assinado' }}
                    </BaseButton>
                </div>
            </form>
        </div>
    </BaseModal>
</template>

