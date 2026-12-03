<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ShieldCheck, UserCheck } from 'lucide-vue-next';
import { computed } from 'vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user as any);

const getRoleBadge = (role?: string) => {
    switch (role) {
        case 'admin':
            return { label: 'ADMIN', variant: 'danger' as const };
        case 'gestor_frota':
            return { label: 'Manutenção', variant: 'warning' as const };
        case 'atendente':
            return { label: 'Atendente Administrativo', variant: 'info' as const };
        case 'motorista':
            return { label: 'Motorista', variant: 'success' as const };
        case 'monitor':
            return { label: 'Monitor', variant: 'success' as const };
        default:
            return { label: 'Operador GTEM', variant: 'neutral' as const };
    }
};
</script>

<template>
    <Head title="Meu Perfil" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                    <UserCheck class="h-5 w-5" />
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-2xl">
                        Meu Perfil
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Gerenciamento de credenciais, nome, e-mail institucional e senha de acesso ao GTEM.
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-6 py-6">
            <!-- Banner de Identidade do Operador Conectado -->
            <div class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#1565C0] text-xl font-black text-white shadow-md border-2 border-white/20">
                            {{ user?.name ? user.name.charAt(0).toUpperCase() : 'U' }}
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">
                                    {{ user?.name || 'Operador GTEM' }}
                                </h2>
                                <BaseBadge :variant="getRoleBadge(user?.role).variant">
                                    {{ getRoleBadge(user?.role).label }}
                                </BaseBadge>
                            </div>

                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ user?.email }}
                            </p>

                            <div class="mt-1 flex items-center gap-2 text-[11px] font-medium text-slate-400">
                                <span>Prefeitura de Pirapora / MG</span>
                                <span>•</span>
                                <span>Secretaria Municipal de Educação (SEMED)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulário 1: Dados Pessoais (Nome e E-mail) -->
            <div class="rounded-xl border border-slate-200/80 bg-white p-5 sm:p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                />
            </div>

            <!-- Formulário 2: Segurança & Senha -->
            <div class="rounded-xl border border-slate-200/80 bg-white p-5 sm:p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <UpdatePasswordForm />
            </div>

            <!-- Nota de Governança e Preservação de Auditoria -->
            <div class="rounded-xl border border-slate-200/80 bg-slate-50/80 p-4 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-400 flex items-start gap-3">
                <ShieldCheck class="h-5 w-5 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
                <div>
                    <strong class="font-bold text-slate-800 dark:text-slate-200">Política Institucional de Contas e Auditoria (SEMED):</strong>
                    <p class="mt-0.5 leading-relaxed">
                        Por exigência de rastreabilidade e auditoria administrativa municipal (SEMED), as contas de operadores não podem ser excluídas a fim de preservar o histórico de emissões, matrículas, chamadas e movimentações. Caso um servidor seja desligado ou transferido, a Coordenação Geral realiza a <strong>inativação da conta</strong>, bloqueando imediatamente o acesso e mantendo os registros vinculados intactos.
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
