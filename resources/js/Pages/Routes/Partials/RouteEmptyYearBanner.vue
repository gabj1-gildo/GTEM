<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { router, usePage } from '@inertiajs/vue3';
import { Copy, History, Sparkles } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    anoLetivo: number;
    rotasAnoAnteriorCount: number;
}>();

const emit = defineEmits<{
    (e: 'cloned'): void;
}>();

const page = usePage<any>();
const isLoading = ref(false);

const canManageRoutes = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});

const anoOrigem = computed(() => props.anoLetivo - 1);

const handleClonar = () => {
    if (!canManageRoutes.value) return;

    if (
        !confirm(
            `Deseja realmente clonar as ${props.rotasAnoAnteriorCount} rotas do ano de ${anoOrigem.value} para ${props.anoLetivo}?\n\nAs rotas de ${anoOrigem.value} permanecerão intactas e uma nova malha independente será criada para ${props.anoLetivo}.`
        )
    ) {
        return;
    }

    isLoading.value = true;
    router.post(
        route('linhas.clonar-ano'),
        {
            ano_origem: anoOrigem.value,
            ano_destino: props.anoLetivo,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                isLoading.value = false;
                emit('cloned');
            },
        }
    );
};
</script>

<template>
    <div
        class="relative overflow-hidden rounded-xl border border-indigo-200 bg-gradient-to-r from-indigo-50/80 via-white to-sky-50/80 p-6 shadow-sm dark:border-indigo-900/60 dark:from-indigo-950/30 dark:via-slate-900 dark:to-sky-950/30"
    >
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-600/25 dark:bg-indigo-500"
                >
                    <Sparkles class="h-6 w-6" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                            Ano Letivo {{ anoLetivo }}: Nenhuma Linha Cadastrada
                        </h3>
                        <span
                            class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/80 dark:text-indigo-300"
                        >
                            <History class="h-3 w-3" />
                            Histórico Disponível
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Foram encontradas
                        <strong class="font-semibold text-indigo-600 dark:text-indigo-400">
                            {{ rotasAnoAnteriorCount }} rotas e itinerários
                        </strong>
                        no ano letivo anterior ({{ anoOrigem }}). Você pode importar toda a estrutura viária, escolas atendidas e motoristas titulares para iniciar as operações de {{ anoLetivo }}.
                    </p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        * As linhas de {{ anoOrigem }} permanecerão arquivadas e inalteradas para histórico operacional e relatórios gerenciais da SEMED.
                    </p>
                </div>
            </div>

            <div v-if="canManageRoutes" class="shrink-0">
                <BaseButton
                    variant="primary"
                    :loading="isLoading"
                    :disabled="isLoading"
                    @click="handleClonar"
                    class="w-full sm:w-auto"
                >
                    <Copy class="mr-2 h-4 w-4" />
                    Importar Malha de {{ anoOrigem }} ({{ rotasAnoAnteriorCount }})
                </BaseButton>
            </div>
        </div>
    </div>
</template>

