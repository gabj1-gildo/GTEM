<script setup lang="ts">
import GtemIcon, { type GtemIconName } from '@/Components/GtemIcon.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ExternalLink, LogOut, User as UserIcon, X } from 'lucide-vue-next';

defineProps<{
    isOpen: boolean;
}>();

defineEmits<{
    (e: 'close'): void;
}>();

interface NavItem {
    name: string;
    route: string;
    activeRule: string;
    icon: GtemIconName;
    external?: boolean;
}

interface NavGroup {
    id: string;
    title?: string;
    markerColor?: string;
    titleColor?: string;
    items: NavItem[];
}

// Sequência solicitada: Painel geral, Operação, Cadastros, Gestão e Relatórios.
// Barra estilizada com marcadores visuais por módulo, sem sanfona e compacta sem rolagem vertical.
const navigationGroups: NavGroup[] = [
    {
        id: 'geral',
        items: [
            {
                name: 'Painel geral',
                route: 'dashboard',
                activeRule: 'dashboard',
                icon: 'painel',
            },
        ],
    },
    {
        id: 'operacao',
        title: 'OPERAÇÃO',
        markerColor: 'bg-blue-600',
        titleColor: 'text-blue-700 dark:text-blue-400',
        items: [
            {
                name: 'Matrículas e rematrículas',
                route: 'admin.rematriculas.index',
                activeRule: 'admin.rematriculas.*',
                icon: 'matricula',
            },
            {
                name: 'Chamada e frequência',
                route: 'frequencia.index',
                activeRule: 'frequencia.*',
                icon: 'frequencia',
            },
            {
                name: 'Planejamento de escalas',
                route: 'planejamento-escalas.index',
                activeRule: 'planejamento-escalas.*',
                icon: 'calendario',
            },
            {
                name: 'Manutenções e O.S.',
                route: 'manutencoes.index',
                activeRule: 'manutencoes.*',
                icon: 'manutencao',
            },
            {
                name: 'Abastecimentos',
                route: 'abastecimentos.index',
                activeRule: 'abastecimentos.*',
                icon: 'abastecimento',
            },
            {
                name: 'Portal da Família',
                route: 'rematricula.index',
                activeRule: 'rematricula.*',
                icon: 'portal-familia',
                external: true,
            },
        ],
    },
    {
        id: 'cadastros',
        title: 'CADASTROS',
        markerColor: 'bg-indigo-600',
        titleColor: 'text-indigo-700 dark:text-indigo-400',
        items: [
            {
                name: 'Estudantes e vagas',
                route: 'alunos.index',
                activeRule: 'alunos.*',
                icon: 'alunos',
            },
            {
                name: 'Escolas e zoneamento',
                route: 'escolas.index',
                activeRule: 'escolas.*',
                icon: 'escola',
            },
            {
                name: 'Bairros e comunidades',
                route: 'bairros.index',
                activeRule: 'bairros.*',
                icon: 'comunidades',
            },
            {
                name: 'Frota e veículos',
                route: 'veiculos.index',
                activeRule: 'veiculos.*',
                icon: 'frota',
            },
            {
                name: 'Motoristas e escalas',
                route: 'motoristas.index',
                activeRule: 'motoristas.*',
                icon: 'motoristas',
            },
            {
                name: 'Rotas e itinerários',
                route: 'linhas.index',
                activeRule: 'linhas.*',
                icon: 'rotas',
            },
        ],
    },
    {
        id: 'gestao',
        title: 'GESTÃO',
        markerColor: 'bg-amber-500',
        titleColor: 'text-amber-700 dark:text-amber-400',
        items: [
            {
                name: 'Anos letivos e ciclos',
                route: 'anos-letivos.index',
                activeRule: 'anos-letivos.*',
                icon: 'calendario',
            },
            {
                name: 'Usuários e permissões',
                route: 'usuarios.index',
                activeRule: 'usuarios.*',
                icon: 'usuarios',
            },
        ],
    },
    {
        id: 'relatorios',
        title: 'RELATÓRIOS',
        markerColor: 'bg-emerald-600',
        titleColor: 'text-emerald-700 dark:text-emerald-400',
        items: [
            {
                name: 'Relatórios',
                route: 'relatorios.index',
                activeRule: 'relatorios.*',
                icon: 'relatorios',
            },
            {
                name: 'Auditoria',
                route: 'auditoria.index',
                activeRule: 'auditoria.*',
                icon: 'auditoria',
            },
        ],
    },
];

const isItemActive = (item: NavItem): boolean => {
    try {
        return (window as any).route().current(item.activeRule);
    } catch {
        return false;
    }
};

const page = usePage();

const isItemVisible = (item: NavItem): boolean => {
    const role = (page.props.auth as any)?.user?.role || 'atendente';

    const roleMatrix: Record<string, string[]> = {
        'dashboard': ['admin', 'gestor_frota', 'atendente', 'motorista', 'monitor'],
        'admin.rematriculas.index': ['admin', 'atendente'],
        'frequencia.index': ['admin', 'atendente', 'motorista', 'monitor'],
        'planejamento-escalas.index': ['admin', 'atendente', 'motorista'],
        'manutencoes.index': ['admin', 'gestor_frota', 'atendente', 'motorista'],
        'abastecimentos.index': ['admin', 'gestor_frota', 'atendente', 'motorista'],
        'rematricula.index': ['admin', 'atendente'],
        'alunos.index': ['admin', 'atendente', 'motorista', 'monitor'],
        'escolas.index': ['admin', 'atendente'],
        'bairros.index': ['admin', 'atendente'],
        'veiculos.index': ['admin', 'gestor_frota', 'atendente'],
        'motoristas.index': ['admin', 'atendente'],
        'linhas.index': ['admin', 'atendente'],
        'anos-letivos.index': ['admin', 'atendente'],
        'usuarios.index': ['admin'],
        'relatorios.index': ['admin', 'gestor_frota', 'atendente'],
        'auditoria.index': ['admin'],
    };

    const allowed = roleMatrix[item.route];
    return allowed ? allowed.includes(role) : true;
};

const getItemName = (item: NavItem): string => {
    const role = (page.props.auth as any)?.user?.role;
    if (item.route === 'alunos.index' && (role === 'motorista' || role === 'monitor')) {
        return 'Meus passageiros';
    }
    if (item.route === 'planejamento-escalas.index' && role === 'motorista') {
        return 'Minhas escalas';
    }
    if (item.route === 'manutencoes.index' && role === 'motorista') {
        return 'Manutenções do veículo';
    }
    if (item.route === 'relatorios.index' && role === 'gestor_frota') {
        return 'Relatório de custos';
    }
    return item.name;
};
</script>

<template>
    <!-- Overlay no Mobile -->
    <Transition
        enter-active-class="transition-opacity ease-linear duration-300"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity ease-linear duration-300"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="isOpen"
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
            @click="$emit('close')"
        />
    </Transition>

    <!-- Sidebar Container Pinned (h-full & shrink-0) -->
    <aside
        class="fixed inset-y-0 left-0 z-50 flex h-full w-64 shrink-0 flex-col border-r border-slate-200/90 bg-[#F8FAFC] shadow-[1px_0_12px_-4px_rgba(18,50,78,0.06)] transition-transform duration-200 ease-in-out dark:border-slate-800 dark:bg-slate-900 lg:static lg:h-full lg:translate-x-0 print:hidden"
        :class="isOpen ? 'translate-x-0' : '-translate-x-full'"
    >
        <!-- Mobile Header com botão de fechar -->
        <div class="flex h-14 items-center justify-between px-4 border-b border-slate-200 dark:border-slate-800 lg:hidden">
            <div class="flex items-center gap-2">
                <img src="/logo-gtem.png" alt="GTEM" class="h-6 w-6 object-contain" />
                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    Menu GTEM
                </span>
            </div>
            <button
                type="button"
                class="rounded p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                @click="$emit('close')"
            >
                <X class="h-5 w-5" />
            </button>
        </div>

        <!-- Navegação sem sanfona e compacta para não ter rolagem vertical -->
        <nav class="flex min-h-0 flex-1 flex-col justify-start overflow-y-auto px-3 py-2 custom-scrollbar">
            <div
                v-for="(group, index) in navigationGroups.filter(g => g.items.some(isItemVisible))"
                :key="group.id"
                :class="index > 0 ? 'mt-2 pt-2 border-t border-slate-200/70 dark:border-slate-800' : ''"
            >
                <!-- Título da Categoria Estilizado com Marcador Colorido -->
                <div
                    v-if="group.title"
                    class="flex items-center gap-1.5 px-2 pb-1 text-[10.5px] font-bold uppercase tracking-wider select-none"
                    :class="group.titleColor"
                >
                    <span
                        v-if="group.markerColor"
                        class="h-3 w-1 rounded-full shrink-0 shadow-2xs"
                        :class="group.markerColor"
                    />
                    <span>{{ group.title }}</span>
                </div>

                <!-- Itens da Categoria -->
                <div class="space-y-0.5">
                    <Link
                        v-for="item in group.items.filter(isItemVisible)"
                        :key="item.name"
                        :href="route(item.route)"
                        class="group relative flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[12.5px] transition-all duration-150"
                        :class="[
                            isItemActive(item)
                                ? 'bg-white font-bold text-blue-600 shadow-xs border border-blue-200/90 dark:bg-slate-800 dark:text-blue-400 dark:border-blue-700'
                                : 'font-medium text-slate-600 hover:bg-white/80 hover:text-slate-900 hover:shadow-2xs dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'
                        ]"
                        @click="$emit('close')"
                    >
                        <!-- Pílula indicadora azul lateral no item ativo -->
                        <span
                            v-if="isItemActive(item)"
                            class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-md bg-blue-600 dark:bg-blue-400"
                        />

                        <!-- Ícone com destaque coerente -->
                        <GtemIcon
                            :name="item.icon"
                            class="h-[17px] w-[17px] shrink-0 transition-colors"
                            :class="[
                                isItemActive(item)
                                    ? 'text-blue-600 dark:text-blue-400'
                                    : 'text-slate-400 group-hover:text-blue-600 dark:text-slate-400 dark:group-hover:text-blue-300'
                            ]"
                        />

                        <span class="flex-1 truncate">{{ getItemName(item) }}</span>

                        <ExternalLink
                            v-if="item.external"
                            class="h-3.5 w-3.5 shrink-0 text-slate-400 group-hover:text-blue-600 dark:text-slate-500"
                        />
                    </Link>
                </div>
            </div>
        </nav>

        <!-- Seção do Usuário: Perfil e Sair -->
        <div class="shrink-0 border-t border-slate-200/90 bg-slate-50/80 p-2.5 dark:border-slate-800 dark:bg-slate-900/80">
            <div class="grid grid-cols-2 gap-2">
                <Link
                    :href="route('profile.edit')"
                    class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200/90 bg-white px-2 py-2 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-blue-600 dark:hover:bg-slate-700"
                    title="Configurações da Minha Conta"
                    @click="$emit('close')"
                >
                    <UserIcon class="h-3.5 w-3.5 text-blue-600 dark:text-blue-400" />
                    <span>Meu Perfil</span>
                </Link>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-rose-200/90 bg-white px-2 py-2 text-xs font-semibold text-rose-700 shadow-2xs transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-800 dark:border-rose-900/50 dark:bg-slate-800 dark:text-rose-400 dark:hover:border-rose-800 dark:hover:bg-rose-950/40"
                    title="Encerrar sessão no sistema"
                >
                    <LogOut class="h-3.5 w-3.5 text-rose-600 dark:text-rose-400" />
                    <span>Sair</span>
                </Link>
            </div>
        </div>

        <!-- Rodapé da Barra Lateral -->
        <div class="shrink-0 border-t border-slate-200/80 bg-white/70 px-3.5 py-2 dark:border-slate-800 dark:bg-slate-900/70">
            <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                <span class="flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 shadow-2xs" />
                    SEMED • Pirapora / MG
                </span>
                <span class="text-[10px] text-slate-400">v1.0</span>
            </div>
        </div>
    </aside>
</template>
