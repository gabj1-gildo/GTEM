<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import {
    Check,
    CheckCircle2,
    Clock,
    Copy,
    Mail,
    Send,
    Trash2,
    UserPlus,
    Users,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface InvitationItem {
    id: number;
    email: string;
    name: string | null;
    role: string;
    token: string;
    url: string;
    invited_by_name: string;
    expires_at: string;
    is_expired: boolean;
    is_accepted: boolean;
    status: 'ACEITO' | 'EXPIRADO' | 'PENDENTE';
    created_at: string;
}

const props = defineProps<{
    show: boolean;
    invitations?: InvitationItem[];
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const page = usePage();
const flashConviteGerado = computed(() => (page.props as any).flash?.convite_gerado);

const copiedLinkId = ref<number | string | null>(null);

const form = useForm({
    email: '',
    name: '',
    role: 'atendente',
    dias_validade: 7,
});

const roleOptions = [
    { label: 'ADMIN (Acesso Pleno)', value: 'admin' },
    { label: 'Atendente Administrativo (Geral Operacional)', value: 'atendente' },
    { label: 'Manutenção (Veículos, O.S., Abastecimentos e Relatório de Custos)', value: 'gestor_frota' },
    { label: 'Motorista (Escalas, Abastecimento, Chamada e Passageiros)', value: 'motorista' },
    { label: 'Monitor (Chamada e Passageiros da Escala)', value: 'monitor' },
];

const validityOptions = [
    { label: '3 dias', value: '3' },
    { label: '7 dias (Recomendado)', value: '7' },
    { label: '15 dias', value: '15' },
    { label: '30 dias', value: '30' },
];

const submitInvite = () => {
    form.post(route('usuarios.convites.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('email', 'name');
        },
    });
};

const copyToClipboard = async (url: string, id: number | string) => {
    try {
        await navigator.clipboard.writeText(url);
        copiedLinkId.value = id;
        setTimeout(() => {
            if (copiedLinkId.value === id) {
                copiedLinkId.value = null;
            }
        }, 3000);
    } catch (e) {
        // Fallback
        copiedLinkId.value = id;
    }
};

const revokeInvitation = (id: number) => {
    if (confirm('Tem certeza que deseja revogar este convite de acesso? O link deixará de funcionar.')) {
        router.delete(route('usuarios.convites.destroy', id), {
            preserveScroll: true,
        });
    }
};

const getRoleBadgeVariant = (role: string) => {
    switch (role) {
        case 'admin': return 'danger';
        case 'gestor_frota': return 'warning';
        case 'atendente': return 'info';
        case 'motorista': return 'success';
        case 'monitor': return 'success';
        default: return 'neutral';
    }
};

const getStatusBadge = (inv: InvitationItem) => {
    if (inv.is_accepted) return { label: 'Aceito', variant: 'success' as const };
    if (inv.is_expired) return { label: 'Expirado', variant: 'danger' as const };
    return { label: 'Pendente', variant: 'warning' as const };
};
</script>

<template>
    <BaseModal
        :show="show"
        title="Convidar Novo Operador do GTEM"
        max-width="3xl"
        @close="$emit('close')"
    >
        <div class="space-y-6">
            <!-- Banner de Convite Gerado com Sucesso -->
            <div
                v-if="flashConviteGerado"
                class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-950 dark:bg-emerald-950/40"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-2.5">
                        <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5" />
                        <div>
                            <h4 class="text-sm font-bold text-emerald-900 dark:text-emerald-200">
                                Convite Criado com Sucesso!
                            </h4>
                            <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5">
                                Envie o link abaixo para <strong>{{ flashConviteGerado.email }}</strong> para que ele defina sua senha:
                            </p>
                            <div class="mt-2.5 flex items-center gap-2">
                                <input
                                    type="text"
                                    readonly
                                    :value="flashConviteGerado.url"
                                    class="w-full rounded-md border border-emerald-300 bg-white px-3 py-1.5 text-xs text-slate-800 font-mono select-all dark:border-emerald-800 dark:bg-slate-900 dark:text-slate-200"
                                />
                                <BaseButton
                                    variant="primary"
                                    size="sm"
                                    type="button"
                                    class="shrink-0"
                                    @click="copyToClipboard(flashConviteGerado.url, 'new')"
                                >
                                    <Check v-if="copiedLinkId === 'new'" class="mr-1.5 h-3.5 w-3.5 text-emerald-300" />
                                    <Copy v-else class="mr-1.5 h-3.5 w-3.5" />
                                    <span>{{ copiedLinkId === 'new' ? 'Copiado!' : 'Copiar Link' }}</span>
                                </BaseButton>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulário de Criação do Convite -->
            <form class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 space-y-4 dark:border-slate-800 dark:bg-slate-800/40" @submit.prevent="submitInvite">
                <div class="flex items-center gap-2 border-b border-slate-200/70 pb-2 dark:border-slate-700">
                    <Send class="h-4 w-4 text-indigo-500" />
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        Gerar Novo Link de Acesso
                    </h3>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <!-- E-mail -->
                    <div>
                        <BaseInput
                            v-model="form.email"
                            label="E-mail Institucional *"
                            type="email"
                            required
                            placeholder="operador@educacao.pirapora.mg.gov.br"
                            :error="form.errors.email"
                        />
                    </div>

                    <!-- Nome (Opcional) -->
                    <div>
                        <BaseInput
                            v-model="form.name"
                            label="Nome do Convidado (Opcional)"
                            placeholder="Ex: Carlos Eduardo Silva"
                            :error="form.errors.name"
                        />
                    </div>

                    <!-- Perfil Atribuído -->
                    <div>
                        <BaseSelect
                            :model-value="form.role"
                            label="Perfil / Nível de Acesso *"
                            :options="roleOptions"
                            @update:model-value="form.role = String($event)"
                        />
                    </div>

                    <!-- Validade -->
                    <div>
                        <BaseSelect
                            :model-value="String(form.dias_validade)"
                            label="Prazo de Expiração do Convite"
                            :options="validityOptions"
                            @update:model-value="form.dias_validade = Number($event)"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end pt-1">
                    <BaseButton
                        variant="primary"
                        size="sm"
                        type="submit"
                        :disabled="form.processing || !form.email"
                    >
                        <Send class="mr-1.5 h-3.5 w-3.5" />
                        <span>{{ form.processing ? 'Gerando link...' : 'Gerar Convite de Acesso' }}</span>
                    </BaseButton>
                </div>
            </form>

            <!-- Lista de Convites Recentes -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Clock class="h-4 w-4 text-slate-400" />
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                            Histórico de Convites Emitidos
                        </h4>
                    </div>
                    <span class="text-xs text-slate-400">
                        {{ invitations?.length || 0 }} registros
                    </span>
                </div>

                <div v-if="!invitations || invitations.length === 0" class="rounded-lg border border-slate-200/80 p-6 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    Nenhum convite emitido até o momento.
                </div>

                <div v-else class="max-h-64 overflow-y-auto rounded-lg border border-slate-200/80 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 sticky top-0 text-[11px] font-semibold uppercase text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            <tr>
                                <th class="px-3 py-2">E-mail / Nome</th>
                                <th class="px-3 py-2">Perfil</th>
                                <th class="px-3 py-2">Validade</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                            <tr v-for="inv in invitations" :key="inv.id" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                <td class="px-3 py-2.5">
                                    <p class="font-bold text-slate-800 dark:text-slate-200">{{ inv.email }}</p>
                                    <p v-if="inv.name" class="text-[11px] text-slate-400">{{ inv.name }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <BaseBadge :variant="getRoleBadgeVariant(inv.role)" size="sm">
                                        {{ inv.role }}
                                    </BaseBadge>
                                </td>
                                <td class="px-3 py-2.5 text-slate-500 dark:text-slate-400">
                                    {{ inv.expires_at }}
                                </td>
                                <td class="px-3 py-2.5">
                                    <BaseBadge :variant="getStatusBadge(inv).variant" size="sm">
                                        {{ getStatusBadge(inv).label }}
                                    </BaseBadge>
                                </td>
                                <td class="px-3 py-2.5 text-right space-x-1">
                                    <!-- Copiar Link se ainda não aceito -->
                                    <button
                                        v-if="!inv.is_accepted"
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                        :title="inv.url"
                                        @click="copyToClipboard(inv.url, inv.id)"
                                    >
                                        <Check v-if="copiedLinkId === inv.id" class="h-3 w-3 text-emerald-500" />
                                        <Copy v-else class="h-3 w-3" />
                                        <span>{{ copiedLinkId === inv.id ? 'Copiado' : 'Link' }}</span>
                                    </button>

                                    <!-- Revogar Convite -->
                                    <button
                                        v-if="!inv.is_accepted"
                                        type="button"
                                        class="inline-flex items-center rounded border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
                                        title="Revogar este convite"
                                        @click="revokeInvitation(inv.id)"
                                    >
                                        <Trash2 class="h-3 w-3" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end">
                <BaseButton variant="secondary" size="sm" type="button" @click="$emit('close')">
                    Fechar
                </BaseButton>
            </div>
        </template>
    </BaseModal>
</template>
