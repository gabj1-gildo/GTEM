<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { AnoLetivoItem } from '@/types/ano-letivo';
import { router } from '@inertiajs/vue3';
import {
    Calendar,
    CheckCircle2,
    Clock,
    Edit3,
    GraduationCap,
    Loader2,
    Lock,
    Sparkles,
    Star,
    Unlock,
} from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    anosLetivos: AnoLetivoItem[];
}>();

const emit = defineEmits<{
    (e: 'edit', anoLetivo: AnoLetivoItem): void;
}>();

const { formatDate } = useFormatters();
const loadingAction = ref<string | null>(null);

const getStatusBadge = (status: string) => {
    switch (status) {
        case 'ABERTO':
            return { variant: 'success' as const, label: 'Aberto / Vigente' };
        case 'PLANEJAMENTO':
            return { variant: 'info' as const, label: 'Em Planejamento' };
        case 'ENCERRADO':
            return { variant: 'neutral' as const, label: 'Encerrado (Histórico)' };
        default:
            return { variant: 'neutral' as const, label: status };
    }
};

const tornarAtivo = (ano: AnoLetivoItem) => {
    loadingAction.value = `ativo-${ano.id}`;
    router.post(
        route('anos-letivos.tornar-ativo', ano.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                loadingAction.value = null;
            },
        }
    );
};

const toggleRematricula = (ano: AnoLetivoItem) => {
    loadingAction.value = `rematricula-${ano.id}`;
    router.post(
        route('anos-letivos.toggle-rematricula', ano.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                loadingAction.value = null;
            },
        }
    );
};
</script>

<template>
    <div class="overflow-hidden rounded-md border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div v-if="anosLetivos.length === 0" class="p-8">
            <EmptyState
                title="Nenhum ano letivo cadastrado"
                description="Cadastre o primeiro ano letivo para iniciar a gestão operacional do transporte."
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-4">Ano & Identificação</th>
                        <th class="px-6 py-4">Período Letivo</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Rematrículas Online</th>
                        <th class="px-6 py-4">Matrículas & Fila</th>
                        <th class="px-6 py-4 text-right">Ações Operacionais</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr
                        v-for="item in anosLetivos"
                        :key="item.id"
                        class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                        :class="item.ativo ? 'bg-emerald-50/20 dark:bg-emerald-950/10' : ''"
                    >
                        <!-- Ano & Identificação -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2.5">
                                <div class="font-bold text-base text-slate-900 dark:text-white">
                                    {{ item.ano }}
                                </div>
                                <span
                                    v-if="item.ativo"
                                    class="inline-flex items-center gap-1 rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300/40"
                                >
                                    <Star class="h-3 w-3 fill-emerald-600 dark:fill-emerald-400 text-emerald-600 dark:text-emerald-400" />
                                    OFICIAL ATIVO
                                </span>
                            </div>
                            <div class="text-xs text-slate-400 font-medium">
                                {{ item.nome }}
                            </div>
                        </td>

                        <!-- Período Letivo -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-1.5 text-slate-800 dark:text-slate-200 font-medium">
                                <Calendar class="h-3.5 w-3.5 text-indigo-500 shrink-0" />
                                <span>{{ formatDate(item.data_inicio) }} a {{ formatDate(item.data_fim) }}</span>
                            </div>
                            <div class="text-xs text-slate-400">
                                {{ item.dias_letivos }} dias letivos previstos
                            </div>
                        </td>

                        <!-- Status -->
                        <td class="px-6 py-4">
                            <BaseBadge :variant="getStatusBadge(item.status).variant">
                                {{ getStatusBadge(item.status).label }}
                            </BaseBadge>
                        </td>

                        <!-- Rematrículas Online -->
                        <td class="px-6 py-4">
                            <button
                                type="button"
                                :disabled="loadingAction === `rematricula-${item.id}`"
                                class="inline-flex items-center gap-1.5 rounded px-2.5 py-1 text-xs font-semibold transition border disabled:opacity-60"
                                :class="item.permite_rematricula
                                    ? 'bg-sky-50 text-sky-700 border-sky-200 hover:bg-sky-100 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800'
                                    : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'"
                                title="Clique para alternar abertura de rematrículas"
                                @click="toggleRematricula(item)"
                            >
                                <Loader2 v-if="loadingAction === `rematricula-${item.id}`" class="h-3 w-3 animate-spin" />
                                <component :is="item.permite_rematricula ? Unlock : Lock" v-else class="h-3 w-3" />
                                <span>{{ item.permite_rematricula ? 'Liberada (Aberta)' : 'Fechada' }}</span>
                            </button>
                        </td>

                        <!-- Matrículas & Fila -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3 text-xs">
                                <div class="flex items-center gap-1 text-slate-700 dark:text-slate-300 font-medium">
                                    <GraduationCap class="h-3.5 w-3.5 text-indigo-500" />
                                    <span>{{ item.total_matriculas ?? 0 }} vagas</span>
                                </div>
                                <div class="flex items-center gap-1 text-amber-600 dark:text-amber-400 font-medium">
                                    <Clock class="h-3.5 w-3.5" />
                                    <span>{{ item.total_espera ?? 0 }} espera</span>
                                </div>
                            </div>
                        </td>

                        <!-- Ações -->
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    v-if="!item.ativo"
                                    type="button"
                                    :disabled="loadingAction === `ativo-${item.id}`"
                                    class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300 dark:hover:bg-emerald-900/60 disabled:opacity-60"
                                    title="Tornar este ano o Ano Ativo Oficial"
                                    @click="tornarAtivo(item)"
                                >
                                    <Loader2 v-if="loadingAction === `ativo-${item.id}`" class="h-3.5 w-3.5 animate-spin" />
                                    <CheckCircle2 v-else class="h-3.5 w-3.5" />
                                    <span>Definir Ativo</span>
                                </button>

                                <button
                                    type="button"
                                    class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    title="Editar informações do ano letivo"
                                    @click="$emit('edit', item)"
                                >
                                    <Edit3 class="h-4 w-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
