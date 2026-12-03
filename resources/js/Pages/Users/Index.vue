<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { SystemUser, UserOptions, UserStats } from '@/types/user';
import { Head, router, usePage } from '@inertiajs/vue3';
import { RotateCcw, Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import UserFormModal from './Partials/UserFormModal.vue';
import UserHeader from './Partials/UserHeader.vue';
import UserInviteModal from './Partials/UserInviteModal.vue';
import UserTable from './Partials/UserTable.vue';

const props = defineProps<{
    users: {
        data: SystemUser[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        current_page: number;
        last_page: number;
        total: number;
    };
    convites?: any[];
    filters: {
        search?: string | null;
        role?: string | null;
        status?: string | null;
    };
    options?: UserOptions;
    stats: UserStats;
}>();

const page = usePage();
const authUserId = computed(() => page.props.auth?.user?.id);

const searchFilter = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || '');
const statusFilter = ref(props.filters.status || '');

const roleFilterOptions = [
    { value: '', label: 'Todos os Cargos' },
    { value: 'admin', label: 'ADMIN' },
    { value: 'atendente', label: 'Atendente Administrativo' },
    { value: 'gestor_frota', label: 'Manutenção' },
    { value: 'motorista', label: 'Motorista' },
    { value: 'monitor', label: 'Monitor' },
];

const statusFilterOptions = [
    { value: '', label: 'Todas as Situações' },
    { value: 'ativo', label: 'Apenas Ativos' },
    { value: 'inativo', label: 'Apenas Inativos' },
];

const applyFilters = () => {
    router.get(
        route('usuarios.index'),
        {
            search: searchFilter.value || undefined,
            role: roleFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const clearFilters = () => {
    searchFilter.value = '';
    roleFilter.value = '';
    statusFilter.value = '';
    applyFilters();
};

const isModalOpen = ref(false);
const isInviteModalOpen = ref(false);
const editingUser = ref<SystemUser | null>(null);

const openCreateModal = () => {
    editingUser.value = null;
    isModalOpen.value = true;
};

const openEditModal = (user: SystemUser) => {
    editingUser.value = user;
    isModalOpen.value = true;
};

const handleToggleStatus = (user: SystemUser) => {
    const msg = user.ativo
        ? `Deseja INATIVAR a conta de ${user.name}?\n\nO acesso ao sistema será cortado imediatamente e todos os registros históricos vinculados a este operador serão mantidos.`
        : `Deseja REATIVAR a conta de ${user.name}?\n\nO operador voltará a ter acesso imediato ao sistema.`;

    if (confirm(msg)) {
        router.patch(route('usuarios.toggle-status', user.id), {}, {
            preserveScroll: true,
        });
    }
};

const handleTerminateSession = (user: SystemUser) => {
    const msg = `Deseja realmente desconectar as sessões ativas do operador "${user.name}"?\n\nO acesso será cortado imediatamente e ele precisará fazer login novamente.`;
    if (confirm(msg)) {
        router.post(route('usuarios.encerrar-sessao', user.id), {}, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Usuários e Permissões" />

    <AuthenticatedLayout>
        <template #header>
            <UserHeader
                :stats="stats"
                @new-user="openCreateModal"
                @invite-user="isInviteModalOpen = true"
            />
        </template>

        <div class="space-y-4 py-6">
            <!-- Barra de Busca e Filtros de Perfil e Situação -->
            <form
                @submit.prevent="applyFilters"
                class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:flex-row sm:items-end dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex-1">
                    <BaseInput
                        v-model="searchFilter"
                        label="Buscar Operador"
                        placeholder="Nome, e-mail ou CPF..."
                    />
                </div>

                <div class="w-full sm:w-52">
                    <BaseSelect
                        v-model="roleFilter"
                        label="Perfil de Acesso"
                        :options="roleFilterOptions"
                    />
                </div>

                <div class="w-full sm:w-48">
                    <BaseSelect
                        v-model="statusFilter"
                        label="Situação da Conta"
                        :options="statusFilterOptions"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <BaseButton type="submit" variant="primary">
                        <Search class="mr-1.5 h-4 w-4" />
                        Filtrar
                    </BaseButton>
                    <BaseButton
                        v-if="searchFilter || roleFilter || statusFilter"
                        type="button"
                        variant="outline"
                        @click="clearFilters"
                    >
                        <RotateCcw class="h-4 w-4" />
                    </BaseButton>
                </div>
            </form>

            <UserTable
                :users="users"
                :current-user-id="authUserId"
                @edit="openEditModal"
                @toggle-status="handleToggleStatus"
                @terminate-session="handleTerminateSession"
            />
        </div>

        <!-- Modal 1: Cadastro / Edição Direta pelo Admin -->
        <UserFormModal
            :show="isModalOpen"
            :user="editingUser"
            :options="options"
            @close="isModalOpen = false"
            @saved="isModalOpen = false"
        />

        <!-- Modal 2: Envio de Convites por Link -->
        <UserInviteModal
            :show="isInviteModalOpen"
            :invitations="convites || []"
            @close="isInviteModalOpen = false"
        />
    </AuthenticatedLayout>
</template>
