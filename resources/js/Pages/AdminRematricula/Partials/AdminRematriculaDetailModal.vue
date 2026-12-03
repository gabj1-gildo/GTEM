<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { RematriculaRequest } from '@/types/rematricula-admin';
import { router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bus,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    Edit3,
    FileText,
    GraduationCap,
    KeyRound,
    MapPin,
    Phone,
    RefreshCw,
    Save,
    ShieldAlert,
    User,
    Users,
    XCircle,
} from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    request: RematriculaRequest | null;
    linhas?: Array<{ id: number; nome: string; tipo_itinerario: string }>;
    escolas?: Array<{ id: number; nome: string }>;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'updated'): void;
}>();

const { formatDate, formatCpf, formatPhone } = useFormatters();

const isRejecting = ref(false);
const copied = ref(false);
const regeneratingCode = ref(false);
const editingItemId = ref<number | null>(null);

const itemForm = useForm({
    escola_id: null as number | null,
    turno: 'MANHA',
    serie: '',
    linha_id: null as number | null,
});

const startEditItem = (item: any) => {
    editingItemId.value = item.id;
    itemForm.escola_id = item.escola_id;
    itemForm.turno = item.turno || 'MANHA';
    itemForm.serie = item.serie || '';
    itemForm.linha_id = item.linha_id ?? null;
};

const cancelEditItem = () => {
    editingItemId.value = null;
    itemForm.reset();
};

const saveItemChanges = (itemId: number) => {
    itemForm.put(route('admin.rematriculas.itens.update', itemId), {
        preserveScroll: true,
        onSuccess: () => {
            editingItemId.value = null;
            emit('updated');
        },
    });
};

const copyCode = async (code: string) => {
    try {
        await navigator.clipboard.writeText(code);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch (err) {
        console.error('Falha ao copiar:', err);
    }
};

const regerarCodigo = (responsavelId?: number) => {
    if (!responsavelId) return;
    if (!confirm('Deseja realmente regerar o código de acesso deste responsável? O código anterior deixará de funcionar imediatamente.')) {
        return;
    }
    regeneratingCode.value = true;
    router.post(
        route('admin.rematriculas.regerar-codigo', responsavelId),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                emit('updated');
            },
            onFinish: () => {
                regeneratingCode.value = false;
            },
        }
    );
};

const rejectForm = useForm({
    motivo_recusa: '',
});

watch(
    () => props.show,
    (open) => {
        if (!open) {
            isRejecting.value = false;
            rejectForm.reset();
        }
    }
);

const deferir = () => {
    if (!props.request) return;

    if (
        confirm(
            `Confirma o deferimento e a homologação da rematrícula familiar do protocolo ${props.request.protocolo}? As vagas serão alocadas e os termos gerados.`
        )
    ) {
        router.post(
            route('admin.rematriculas.deferir', props.request.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    emit('updated');
                    emit('close');
                },
            }
        );
    }
};

const indeferir = () => {
    if (!props.request) return;

    rejectForm.post(route('admin.rematriculas.indeferir', props.request.id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('updated');
            emit('close');
        },
    });
};
</script>

<template>
    <BaseModal
        :show="show"
        max-width="3xl"
        @close="$emit('close')"
    >
        <template #title>
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="font-mono text-lg font-bold text-indigo-600 dark:text-indigo-400">
                        {{ request?.protocolo }}
                    </span>
                    <BaseBadge
                        v-if="request"
                        :variant="request.status === 'HOMOLOGADO' ? 'success' : request.status === 'RECUSADO' ? 'danger' : 'warning'"
                    >
                        {{ request.status === 'HOMOLOGADO' ? 'Homologada' : request.status === 'RECUSADO' ? 'Indeferida' : 'Pendente de Análise' }}
                    </BaseBadge>
                </div>
            </div>
        </template>

        <div v-if="request" class="space-y-5">
            <!-- Dados do Responsável & Residência -->
            <div class="rounded-md border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Dados do Responsável Familiar
                </h4>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-slate-400">
                            <User class="h-3.5 w-3.5" />
                            <span>Nome Completo</span>
                        </div>
                        <p class="font-semibold text-slate-900 dark:text-slate-100">
                            {{ request.responsavel?.nome }}
                        </p>
                        <p class="text-xs text-slate-500">
                            CPF: {{ request.responsavel?.cpf ? formatCpf(request.responsavel.cpf) : '—' }}
                            <span v-if="request.responsavel?.data_nascimento"> • Nasc: {{ formatDate(request.responsavel.data_nascimento) }}</span>
                        </p>
                    </div>

                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-slate-400">
                            <Phone class="h-3.5 w-3.5" />
                            <span>Contato Telefônico</span>
                        </div>
                        <p class="font-semibold text-slate-900 dark:text-slate-100">
                            {{ request.responsavel?.telefone ? formatPhone(request.responsavel.telefone) : 'Não informado' }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <div class="flex items-center gap-1.5 text-xs text-slate-400">
                            <MapPin class="h-3.5 w-3.5" />
                            <span>Endereço de Embarque / Residência</span>
                        </div>
                        <p class="font-medium text-slate-800 dark:text-slate-200">
                            {{ request.responsavel?.logradouro }}{{ request.responsavel?.numero ? `, ${request.responsavel.numero}` : '' }} • {{ request.responsavel?.bairro }}
                        </p>
                    </div>
                </div>

                <!-- Credencial de Acesso Familiar à Rematrícula -->
                <div class="mt-3.5 flex flex-col gap-2 rounded-md border border-indigo-200 bg-indigo-50/80 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-indigo-900/60 dark:bg-indigo-950/40">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-md bg-indigo-600 text-white shadow-xs">
                            <KeyRound class="h-4 w-4" />
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-indigo-900 dark:text-indigo-300">
                                Código de Acesso à Rematrícula
                            </div>
                            <div class="font-mono text-base font-extrabold text-indigo-700 dark:text-indigo-300">
                                {{ request.responsavel?.codigo_acesso || 'NÃO GERADO' }}
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            v-if="request.responsavel?.codigo_acesso"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 shadow-xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-750"
                            @click="copyCode(request.responsavel.codigo_acesso)"
                        >
                            <component :is="copied ? Check : Copy" class="h-3.5 w-3.5 text-slate-500" :class="{ 'text-emerald-600': copied }" />
                            <span>{{ copied ? 'Copiado!' : 'Copiar' }}</span>
                        </button>
                        <button
                            type="button"
                            :disabled="regeneratingCode"
                            class="inline-flex items-center gap-1.5 rounded-md border border-indigo-300 bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700 disabled:opacity-60"
                            @click="regerarCodigo(request.responsavel?.id)"
                        >
                            <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': regeneratingCode }" />
                            <span>Regerar</span>
                        </button>
                    </div>
                </div>

                <!-- Comprovante de Residência Anexado -->
                <div v-if="request.comprovante_residencia_path" class="mt-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                    <a
                        :href="`/storage/${request.comprovante_residencia_path}`"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
                    >
                        <FileText class="h-4 w-4" />
                        Visualizar Comprovante de Residência Anexado (PDF/Imagem)
                    </a>
                </div>
            </div>

            <!-- Irmãos / Alunos Solicitados (RN-09) -->
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Estudantes da Família Solicitados ({{ request.itens?.length || 0 }})
                    </h4>
                    <span class="text-xs font-medium text-indigo-600 dark:text-indigo-400">
                        Regra de Agrupamento Familiar (RN-09)
                    </span>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="item in request.itens"
                        :key="item.id"
                        class="rounded-md border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <!-- Modo de Edição Administrativa -->
                        <div v-if="editingItemId === item.id" class="space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                    Editando Dados: {{ item.aluno?.nome }}
                                </span>
                                <span class="text-[11px] text-slate-400">Alterações salvas serão registradas em auditoria</span>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Escola de Destino *</label>
                                    <select
                                        v-model="itemForm.escola_id"
                                        class="mt-1 w-full rounded border border-slate-300 py-1.5 px-2.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        required
                                    >
                                        <option v-for="esc in (escolas || [])" :key="esc.id" :value="esc.id">
                                            {{ esc.nome }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Turno de Estudo *</label>
                                    <select
                                        v-model="itemForm.turno"
                                        class="mt-1 w-full rounded border border-slate-300 py-1.5 px-2.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        required
                                    >
                                        <option value="MANHA">Manhã (Matutino)</option>
                                        <option value="TARDE">Tarde (Vespertino)</option>
                                        <option value="NOITE">Noite (Noturno)</option>
                                        <option value="INTEGRAL">Integral</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Ano / Série Escolar</label>
                                    <input
                                        v-model="itemForm.serie"
                                        type="text"
                                        placeholder="Ex: 5º Ano Fundamental"
                                        class="mt-1 w-full rounded border border-slate-300 py-1.5 px-2.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Linha de Transporte Alocada</label>
                                    <select
                                        v-model="itemForm.linha_id"
                                        class="mt-1 w-full rounded border border-slate-300 py-1.5 px-2.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option :value="null">-- Sem Linha (Aguardando Rota / Fila) --</option>
                                        <option
                                            v-for="l in (linhas || [])"
                                            :key="l.id"
                                            :value="l.id"
                                        >
                                            {{ l.nome }} ({{ l.tipo_itinerario }})
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-1 border-t border-slate-100 dark:border-slate-800">
                                <BaseButton
                                    size="sm"
                                    variant="outline"
                                    type="button"
                                    @click="cancelEditItem"
                                >
                                    Cancelar
                                </BaseButton>
                                <BaseButton
                                    size="sm"
                                    variant="primary"
                                    type="button"
                                    :loading="itemForm.processing"
                                    @click="saveItemChanges(item.id)"
                                >
                                    <Save class="mr-1.5 h-3.5 w-3.5" />
                                    Salvar Alterações
                                </BaseButton>
                            </div>
                        </div>

                        <!-- Exibição Padrão -->
                        <div v-else class="flex items-start justify-between gap-2">
                            <div class="space-y-1">
                                <span class="font-bold text-slate-900 dark:text-slate-100 text-sm">
                                    {{ item.aluno?.nome }}
                                </span>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span class="flex items-center gap-1 font-medium text-slate-700 dark:text-slate-300">
                                        <GraduationCap class="h-3.5 w-3.5 text-indigo-500" />
                                        {{ item.escola?.nome }} ({{ item.turno }})
                                    </span>
                                    <span v-if="item.serie" class="text-slate-400">
                                        • {{ item.serie }}
                                    </span>
                                </div>

                                <div class="pt-1.5 flex flex-wrap items-center gap-2 text-xs">
                                    <span v-if="item.linha" class="flex items-center gap-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                        <Bus class="h-3.5 w-3.5" />
                                        Linha: {{ item.linha.nome }}
                                    </span>
                                    <span v-else class="flex items-center gap-1 text-amber-700 dark:text-amber-400 font-medium">
                                        <AlertTriangle class="h-3.5 w-3.5" />
                                        Sem linha pré-alocada pelo zoneamento
                                    </span>

                                    <button
                                        v-if="request.status === 'PENDENTE'"
                                        type="button"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 ml-2 hover:underline"
                                        @click="startEditItem(item)"
                                    >
                                        <Edit3 class="h-3 w-3" />
                                        Alterar Informações / Linha
                                    </button>

                                    <a
                                        :href="route('admin.rematriculas.itens.termo-pdf', item.id)"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-teal-700 hover:text-teal-900 dark:text-teal-400 ml-2 hover:underline"
                                    >
                                        <FileText class="h-3 w-3" />
                                        Emitir Termo de Rematrícula (PDF)
                                    </a>
                                </div>
                            </div>

                            <BaseBadge
                                :variant="item.status === 'HOMOLOGADO' ? 'success' : item.status === 'FILA_ESPERA' ? 'warning' : item.status === 'RECUSADO' ? 'danger' : 'neutral'"
                            >
                                {{ item.status === 'HOMOLOGADO' ? 'Vaga Concedida' : item.status === 'FILA_ESPERA' ? 'Fila de Espera (Lotada)' : item.status === 'RECUSADO' ? 'Indeferido' : 'Pendente' }}
                            </BaseBadge>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Parecer / Observações se Homologado ou Recusado -->
            <div
                v-if="request.status !== 'PENDENTE'"
                class="rounded-md border p-4"
                :class="request.status === 'HOMOLOGADO' ? 'border-emerald-200 bg-emerald-50/50 dark:border-emerald-950 dark:bg-emerald-950/20' : 'border-rose-200 bg-rose-50/50 dark:border-rose-950 dark:bg-rose-950/20'"
            >
                <div class="flex items-center gap-2">
                    <CheckCircle2 v-if="request.status === 'HOMOLOGADO'" class="h-5 w-5 text-emerald-600" />
                    <XCircle v-else class="h-5 w-5 text-rose-600" />
                    <span class="font-bold text-slate-900 dark:text-slate-100">
                        {{ request.status === 'HOMOLOGADO' ? 'Solicitação Homologada' : 'Solicitação Indeferida' }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                    Analisado por <strong>{{ request.homologado_por?.name || 'Administrador SEMED' }}</strong> em {{ formatDate(request.homologado_em) }}.
                </p>
                <p v-if="request.observacoes" class="mt-2 text-xs italic text-slate-700 dark:text-slate-300">
                    "{{ request.observacoes }}"
                </p>
            </div>

            <!-- Formulário de Indeferimento com Justificativa -->
            <div
                v-if="isRejecting"
                class="rounded-md border border-rose-200 bg-rose-50/60 p-4 dark:border-rose-950 dark:bg-rose-950/20"
            >
                <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-rose-900 dark:text-rose-300">
                    Justificativa do Indeferimento *
                </h4>
                <p class="mb-2 text-xs text-rose-700 dark:text-rose-400">
                    Informe o motivo legal ou técnico (ex: endereço fora do zoneamento da escola pretendida, comprovante em nome de terceiros, etc.).
                </p>
                <textarea
                    v-model="rejectForm.motivo_recusa"
                    rows="3"
                    class="w-full rounded border border-rose-300 bg-white p-2.5 text-xs text-slate-900 focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500 dark:border-rose-700 dark:bg-slate-900 dark:text-slate-100"
                    placeholder="Digite a justificativa detalhada para o responsável..."
                    required
                />
                <p v-if="rejectForm.errors.motivo_recusa" class="mt-1 text-xs text-rose-600">
                    {{ rejectForm.errors.motivo_recusa }}
                </p>

                <div class="mt-3 flex items-center justify-end gap-2">
                    <BaseButton
                        type="button"
                        variant="outline"
                        class="text-xs"
                        @click="isRejecting = false"
                    >
                        Cancelar
                    </BaseButton>
                    <BaseButton
                        type="button"
                        variant="danger"
                        class="text-xs"
                        :loading="rejectForm.processing"
                        @click="indeferir"
                    >
                        Confirmar Recusa
                    </BaseButton>
                </div>
            </div>

            <!-- Barra de Ações (Apenas para solicitações pendentes - Sticky Bottom) -->
            <div
                v-if="request.status === 'PENDENTE' && !isRejecting"
                class="sticky bottom-0 -mx-6 -mb-5 mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-slate-200/80 bg-white/95 px-6 py-3.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10"
            >
                <BaseButton
                    type="button"
                    variant="outline"
                    @click="$emit('close')"
                >
                    Fechar
                </BaseButton>

                <BaseButton
                    type="button"
                    variant="danger"
                    @click="isRejecting = true"
                >
                    <XCircle class="mr-1.5 h-4 w-4" />
                    Indeferir Solicitação
                </BaseButton>

                <BaseButton
                    type="button"
                    variant="primary"
                    @click="deferir"
                >
                    <CheckCircle2 class="mr-1.5 h-4 w-4" />
                    Homologar Matrícula Familiar (RN-09)
                </BaseButton>
            </div>

            <div
                v-else-if="!isRejecting"
                class="sticky bottom-0 -mx-6 -mb-5 mt-6 flex justify-end border-t border-slate-200/80 bg-white/95 px-6 py-3.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10"
            >
                <BaseButton
                    type="button"
                    variant="outline"
                    @click="$emit('close')"
                >
                    Fechar
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
