<script setup lang="ts">
import AppNotifications from '@/Components/AppNotifications.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import GtemIcon from '@/Components/GtemIcon.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Bus, ChevronDown, ExternalLink, Menu, User as UserIcon } from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits<{
    (e: 'toggle-sidebar'): void;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user);

const roleDisplay = computed(() => {
    switch (user.value?.role) {
        case 'admin':
            return 'ADMIN';
        case 'gestor_frota':
            return 'Manutenção';
        case 'atendente':
            return 'Atendente Administrativo';
        case 'motorista':
            return 'Motorista';
        case 'monitor':
            return 'Monitor';
        default:
            return 'Operador SEMED';
    }
});

const openAjuda = () => {
    const inst = (page.props as any).instituicao || {};
    const orgao = inst.secretaria || 'Secretaria Municipal de Educação (SEMED)';
    const tel = inst.telefone || '(38) 3749-6000';
    const end = inst.endereco || 'Rua Antônio Nascimento, 274 - Centro, Pirapora - MG';
    const hor = inst.horario || '08:00 às 17:00';
    const email = inst.email || 'transporte.semed@pirapora.mg.gov.br';

    window.alert(
        `Central de Suporte — ${orgao}\n` +
        `Telefone: ${tel}\n` +
        `E-mail: ${email}\n` +
        `Endereço: ${end}\n` +
        `Horário de Atendimento: ${hor}`
    );
};
</script>

<template>
    <header class="relative z-30 flex h-16 w-full items-center justify-between bg-[#0F2942] px-4 text-white sm:px-6 lg:px-8 shadow-sm print:hidden">
        <!-- Lado Esquerdo: Marca GTEM + Identificação Municipal -->
        <div class="flex items-center gap-3">
            <!-- Botão Hamburger no Mobile -->
            <button
                type="button"
                class="rounded p-2 text-slate-300 hover:bg-white/10 hover:text-white transition lg:hidden"
                title="Abrir menu"
                @click="$emit('toggle-sidebar')"
            >
                <Menu class="h-5 w-5" />
            </button>

            <!-- Logo e Identidade GTEM -->
            <Link :href="route('dashboard')" class="flex items-center gap-3 group">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white/10 p-1 text-white transition group-hover:bg-white/20 border border-white/15 shadow-inner">
                    <img
                        src="/logo-gtem.png"
                        alt="Logo GTEM"
                        class="h-8 w-8 object-contain drop-shadow"
                    />
                </div>
                <div class="flex flex-col">
                    <span class="text-lg font-black tracking-wider leading-none text-white">
                        GTEM
                    </span>
                    <span class="text-[11px] font-normal text-slate-300 leading-tight mt-0.5">
                        Gestão do Transporte Escolar
                    </span>
                </div>
            </Link>

            <!-- Separador Vertical -->
            <div class="hidden md:block h-8 w-px bg-white/20 mx-3" />

            <!-- Dados da Prefeitura de Pirapora / SEMED -->
            <div class="hidden md:flex flex-col">
                <span class="text-xs font-bold uppercase tracking-wider text-white leading-none">
                    PREFEITURA DE PIRAPORA
                </span>
                <span class="text-[11px] text-slate-300 font-normal leading-tight mt-0.5">
                    Secretaria Municipal de Educação
                </span>
            </div>
        </div>

        <!-- Lado Direito: Ajuda, Notificações e Perfil do Usuário -->
        <div class="flex items-center gap-3 sm:gap-4">
            <!-- Botão de Ajuda -->
            <button
                type="button"
                class="hidden sm:flex items-center gap-1.5 text-xs font-medium text-slate-300 hover:text-white transition py-1.5 px-2 rounded hover:bg-white/10"
                title="Central de Ajuda e Suporte"
                @click="openAjuda"
            >
                <GtemIcon name="ajuda" class="h-[18px] w-[18px] text-slate-300" />
                <span>Ajuda</span>
            </button>

            <!-- Separador Vertical -->
            <div class="hidden sm:block h-5 w-px bg-white/20" />

            <!-- Notificações e Alertas Operacionais -->
            <AppNotifications />

            <!-- Menu do Usuário com Dropdown -->
            <div class="relative">
                <Dropdown align="right" width="48">
                    <template #trigger>
                        <button
                            type="button"
                            class="flex items-center gap-2.5 rounded p-1.5 transition hover:bg-white/10 group focus:outline-none"
                        >
                            <!-- Avatar Circular Azul -->
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#1565C0] text-white shadow-xs border border-white/20">
                                <UserIcon class="h-4.5 w-4.5" />
                            </div>

                            <!-- Nome & Cargo Dinâmico (Nome Acima do Cargo) -->
                            <div class="hidden text-left sm:block">
                                <div class="text-xs font-bold text-white group-hover:text-slate-100 leading-none truncate max-w-[150px]">
                                    {{ user?.name || 'Operador' }}
                                </div>
                                <div class="text-[10px] text-emerald-400 font-semibold leading-none mt-1">
                                    {{ roleDisplay }}
                                </div>
                            </div>

                            <ChevronDown class="h-3.5 w-3.5 text-white/80 transition-transform group-hover:text-white" />
                        </button>
                    </template>

                    <template #content>
                        <!-- Identificação do Usuário -->
                        <div class="border-b border-slate-100 px-4 py-2.5 dark:border-slate-800">
                            <p class="text-xs font-bold text-slate-900 dark:text-white">
                                {{ user?.name || 'Coordenador SEMED' }}
                            </p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                {{ user?.email || 'admin@pirapora.mg.gov.br' }}
                            </p>
                        </div>

                        <!-- Links Administrativos -->
                        <div class="py-1">
                            <DropdownLink :href="route('profile.edit')">
                                <div class="flex items-center gap-2">
                                    <GtemIcon name="configuracoes" class="h-4 w-4 text-slate-400" />
                                    <span>Meu Perfil</span>
                                </div>
                            </DropdownLink>

                            <a
                                :href="route('home')"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 transition duration-150 ease-in-out hover:bg-gray-100 focus:bg-gray-100 focus:outline-none dark:text-gray-300 dark:hover:bg-gray-800 dark:focus:bg-gray-800"
                            >
                                <div class="flex items-center gap-2 text-blue-600 dark:text-blue-400">
                                    <ExternalLink class="h-3.5 w-3.5" />
                                    <span>Portal da Família</span>
                                </div>
                            </a>
                        </div>

                        <!-- Logout -->
                        <div class="border-t border-slate-100 py-1 dark:border-slate-800">
                            <DropdownLink :href="route('logout')" method="post" as="button">
                                <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400">
                                    <GtemIcon name="sair" class="h-4 w-4" />
                                    <span>Sair do Sistema</span>
                                </div>
                            </DropdownLink>
                        </div>
                    </template>
                </Dropdown>
            </div>
        </div>
    </header>
</template>
