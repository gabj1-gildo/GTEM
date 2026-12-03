<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { SystemUser, UserFormData, UserOptions } from '@/types/user';
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    user?: SystemUser | null;
    options?: UserOptions;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const form = useForm<UserFormData>({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'atendente',
    motorista_id: null,
    monitor_id: null,
    ativo: true,
    cpf: '',
    telefone: '',
});

// Opções para seleção de motoristas e monitores
const motoristasSelectOptions = computed(() => {
    const list = props.options?.motoristas || [];
    return [
        { value: '', label: 'Nenhum motorista vinculado' },
        ...list.map((m) => ({
            value: m.id,
            label: `${m.nome}${m.cpf ? ` (CPF: ${m.cpf})` : ''}`,
        })),
    ];
});

const monitoresSelectOptions = computed(() => {
    const list = props.options?.monitores || [];
    return [
        { value: '', label: 'Nenhum monitor vinculado' },
        ...list.map((m) => ({
            value: m.id,
            label: m.nome,
        })),
    ];
});

// Validação de campos obrigatórios
const isFormComplete = computed(() => {
    const hasName = form.name.trim().length >= 3;
    const hasEmail = form.email.trim().includes('@');
    const hasRole = !!form.role;
    const pass = form.password || '';
    const hasPass = props.user
        ? pass.length === 0 || (pass.length >= 8 && pass === form.password_confirmation)
        : pass.length >= 8 && pass === form.password_confirmation;
    return hasName && hasEmail && hasRole && hasPass;
});

// Verificação reativa direta de alterações na edição
const isDirty = computed(() => {
    if (!props.user) return true;
    return (
        form.name.trim() !== (props.user.name ?? '').trim() ||
        form.email.trim() !== (props.user.email ?? '').trim() ||
        form.role !== (props.user.role ?? 'atendente') ||
        (form.motorista_id ?? null) !== (props.user.motorista_id ?? null) ||
        (form.monitor_id ?? null) !== (props.user.monitor_id ?? null) ||
        Boolean(form.ativo) !== Boolean(props.user.ativo) ||
        (form.cpf || '').trim() !== (props.user.cpf || '').trim() ||
        (form.telefone || '').trim() !== (props.user.telefone || '').trim() ||
        Boolean(form.password && form.password.length > 0)
    );
});

const canSubmit = computed(() => {
    if (form.processing) return false;
    if (props.user) {
        return isFormComplete.value && isDirty.value;
    }
    return isFormComplete.value;
});

const roleOptions = [
    { value: 'admin', label: 'ADMIN (Acesso Pleno)' },
    { value: 'atendente', label: 'Atendente Administrativo (Geral Operacional)' },
    { value: 'gestor_frota', label: 'Manutenção (Veículos, O.S., Abastecimentos e Relatório de Custos)' },
    { value: 'motorista', label: 'Motorista (Escalas, Abastecimento, Chamada e Passageiros)' },
    { value: 'monitor', label: 'Monitor (Chamada e Passageiros da Escala)' },
];

watch(
    [() => props.show, () => props.user],
    ([isOpen, newUser]) => {
        if (!isOpen) return;
        form.clearErrors();
        if (newUser) {
            form.name = newUser.name ?? '';
            form.email = newUser.email ?? '';
            form.password = '';
            form.password_confirmation = '';
            form.role = newUser.role ?? 'atendente';
            form.motorista_id = newUser.motorista_id ?? null;
            form.monitor_id = newUser.monitor_id ?? null;
            form.ativo = Boolean(newUser.ativo);
            form.cpf = newUser.cpf ?? '';
            form.telefone = newUser.telefone ?? '';
        } else {
            form.reset();
            form.role = 'atendente';
            form.motorista_id = null;
            form.monitor_id = null;
            form.ativo = true;
        }
    },
    { immediate: true }
);

// Limpa vínculos incompatíveis ao alterar o papel
watch(
    () => form.role,
    (newRole) => {
        if (newRole !== 'motorista') {
            form.motorista_id = null;
        }
        if (newRole !== 'monitor') {
            form.monitor_id = null;
        }
    }
);

const submit = () => {
    if (!canSubmit.value) return;
    if (props.user) {
        form.put(route('usuarios.update', props.user.id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
            },
        });
    } else {
        form.post(route('usuarios.store'), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
            },
        });
    }
};
</script>

<template>
    <BaseModal
        :show="show"
        :title="user ? 'Editar Operador' : 'Novo Operador do Sistema'"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <BaseInput
                v-model="form.name"
                label="Nome Completo *"
                placeholder="Ex: João Ferreira Santos"
                :error="form.errors.name"
                required
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <BaseInput
                    v-model="form.email"
                    type="email"
                    label="E-mail Institucional *"
                    placeholder="usuario@pirapora.mg.gov.br"
                    :error="form.errors.email"
                    required
                />

                <BaseSelect
                    v-model="form.role"
                    label="Perfil de Permissão *"
                    :options="roleOptions"
                    :error="form.errors.role"
                    required
                />
            </div>

            <!-- Vínculo Explícito com Motorista -->
            <div v-if="form.role === 'motorista'" class="rounded-md border border-blue-200 bg-blue-50/70 p-3.5 dark:border-blue-900/60 dark:bg-blue-950/30">
                <BaseSelect
                    v-model="form.motorista_id"
                    label="Vincular ao Cadastro de Motorista"
                    :options="motoristasSelectOptions"
                    :error="form.errors.motorista_id"
                    hint="Vincula esta conta ao condutor titular para liberar as escalas, veículos e alunos corretos."
                />
            </div>

            <!-- Vínculo Explícito com Monitor -->
            <div v-if="form.role === 'monitor'" class="rounded-md border border-indigo-200 bg-indigo-50/70 p-3.5 dark:border-indigo-900/60 dark:bg-indigo-950/30">
                <BaseSelect
                    v-model="form.monitor_id"
                    label="Vincular ao Cadastro de Monitor"
                    :options="monitoresSelectOptions"
                    :error="form.errors.monitor_id"
                    hint="Vincula esta conta ao monitor para liberar o acompanhamento e chamada de suas linhas."
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <BaseInput
                    v-model="form.cpf"
                    label="CPF (Opcional)"
                    placeholder="000.000.000-00"
                    :error="form.errors.cpf"
                />

                <BaseInput
                    v-model="form.telefone"
                    label="Telefone / Ramal"
                    placeholder="(38) 99999-0000"
                    :error="form.errors.telefone"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <BaseInput
                    v-model="form.password"
                    type="password"
                    :label="user ? 'Nova Senha (deixe em branco para manter)' : 'Senha de Acesso *'"
                    placeholder="Mínimo de 8 caracteres"
                    :error="form.errors.password"
                    :required="!user"
                />

                <BaseInput
                    v-model="form.password_confirmation"
                    type="password"
                    label="Confirmar Senha"
                    placeholder="Repita a senha"
                    :error="form.errors.password_confirmation"
                    :required="!user || !!form.password"
                />
            </div>

            <div class="rounded-md border border-slate-200 bg-slate-50/75 p-3.5 dark:border-slate-800 dark:bg-slate-800/50">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input
                        v-model="form.ativo"
                        type="checkbox"
                        class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        :disabled="!!(user && user.id === $page.props.auth?.user?.id)"
                    />
                    <div>
                        <span class="text-sm font-semibold text-slate-800 dark:text-slate-200">
                            Conta Ativa
                        </span>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Quando inativo, o usuário perde o acesso imediatamente ao sistema.
                            <span v-if="user && user.id === $page.props.auth?.user?.id" class="text-amber-600 font-medium block mt-0.5">
                                (Você não pode inativar seu próprio usuário logado)
                            </span>
                        </p>
                    </div>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <BaseButton
                    type="button"
                    variant="outline"
                    @click="$emit('close')"
                >
                    Cancelar
                </BaseButton>

                <BaseButton
                    type="submit"
                    variant="primary"
                    :loading="form.processing"
                    :disabled="!canSubmit"
                >
                    {{ user ? 'Salvar Alterações' : 'Criar Operador' }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
