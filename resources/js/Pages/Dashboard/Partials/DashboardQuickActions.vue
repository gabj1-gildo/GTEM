<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Calendar,
    CheckSquare,
    FileText,
    Fuel,
    GraduationCap,
    Map,
    PlusCircle,
    Truck,
    Wrench,
} from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits<{
    (e: 'new-student'): void;
    (e: 'new-maintenance'): void;
}>();

const page = usePage<any>();
const role = computed(() => page.props.auth?.user?.role || 'admin');
</script>

<template>
    <div class="space-y-3">
        <h2 class="text-base font-bold text-slate-900 dark:text-white">
            Acesso rápido
        </h2>

        <!-- GESTOR DE FROTA -->
        <div v-if="role === 'gestor_frota'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <Link
                :href="route('veiculos.index')"
                class="flex items-center justify-center gap-2 rounded bg-[#1565C0] hover:bg-[#0D47A1] px-4 py-3 text-sm font-medium text-white shadow-xs transition active:scale-[0.99]"
            >
                <Truck class="h-4 w-4" />
                <span>Gestão da Frota</span>
            </Link>

            <Link
                :href="route('manutencoes.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <Wrench class="h-4 w-4" />
                <span>Ordens de Manutenção</span>
            </Link>

            <Link
                :href="route('abastecimentos.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <Fuel class="h-4 w-4" />
                <span>Controle de Combustível</span>
            </Link>

            <Link
                :href="route('relatorios.index', { tab: 'manutencoes' })"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <FileText class="h-4 w-4" />
                <span>Relatório de Custos</span>
            </Link>
        </div>

        <!-- MOTORISTA -->
        <div v-else-if="role === 'motorista'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <Link
                :href="route('frequencia.index')"
                class="flex items-center justify-center gap-2 rounded bg-[#1565C0] hover:bg-[#0D47A1] px-4 py-3 text-sm font-medium text-white shadow-xs transition active:scale-[0.99]"
            >
                <CheckSquare class="h-4 w-4" />
                <span>Realizar Chamada</span>
            </Link>

            <Link
                :href="route('planejamento-escalas.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <Calendar class="h-4 w-4" />
                <span>Minhas Escalas</span>
            </Link>

            <Link
                :href="route('alunos.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <GraduationCap class="h-4 w-4" />
                <span>Meus Passageiros</span>
            </Link>

            <Link
                :href="route('abastecimentos.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <Fuel class="h-4 w-4" />
                <span>Registrar Abastecimento</span>
            </Link>
        </div>

        <!-- MONITOR -->
        <div v-else-if="role === 'monitor'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Link
                :href="route('frequencia.index')"
                class="flex items-center justify-center gap-2 rounded bg-[#1565C0] hover:bg-[#0D47A1] px-4 py-3 text-sm font-medium text-white shadow-xs transition active:scale-[0.99]"
            >
                <CheckSquare class="h-4 w-4" />
                <span>Realizar Chamada</span>
            </Link>

            <Link
                :href="route('alunos.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <GraduationCap class="h-4 w-4" />
                <span>Meus Passageiros</span>
            </Link>
        </div>

        <!-- ADMIN E ATENDENTE ADMINISTRATIVO -->
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <Link
                :href="route('alunos.index')"
                class="flex items-center justify-center gap-2 rounded bg-[#1565C0] hover:bg-[#0D47A1] px-4 py-3 text-sm font-medium text-white shadow-xs transition active:scale-[0.99]"
            >
                <PlusCircle class="h-4 w-4" />
                <span>Nova matrícula</span>
            </Link>

            <Link
                :href="route('manutencoes.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <Wrench class="h-4 w-4" />
                <span>Abrir ordem de serviço</span>
            </Link>

            <Link
                :href="route('linhas.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <Map class="h-4 w-4" />
                <span>Zoneamento</span>
            </Link>

            <Link
                :href="route('relatorios.index')"
                class="flex items-center justify-center gap-2 rounded border border-[#1565C0] text-[#1565C0] bg-white hover:bg-blue-50/50 px-4 py-3 text-sm font-medium shadow-xs transition dark:border-blue-400 dark:text-blue-400 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                <FileText class="h-4 w-4" />
                <span>Relatórios oficiais</span>
            </Link>
        </div>
    </div>
</template>
