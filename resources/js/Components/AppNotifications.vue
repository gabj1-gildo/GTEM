<script setup lang="ts">
import GtemIcon, { type GtemIconName } from '@/Components/GtemIcon.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, X } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const page = usePage();
const isOpen = ref(false);
const containerRef = ref<HTMLElement | null>(null);

const notificationsData = computed(() => (page.props as any).notifications ?? { unread_count: 0, items: [] });
const unreadCount = computed(() => notificationsData.value.unread_count ?? 0);
const items = computed(() => notificationsData.value.items ?? []);

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
};

const closeDropdown = () => {
    isOpen.value = false;
};

const handleClickOutside = (event: MouseEvent) => {
    if (containerRef.value && !containerRef.value.contains(event.target as Node)) {
        closeDropdown();
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

const getIcon = (tipo: string): GtemIconName | null => {
    switch (tipo) {
        case 'cnh':
        case 'curso':
            return 'auditoria';
        case 'oleo':
        case 'manutencao':
            return 'manutencao';
        case 'rematricula':
            return 'termo-assinado';
        case 'frequencia':
            return 'frequencia';
        default:
            return null;
    }
};

const navigateTo = (link: string) => {
    closeDropdown();
    router.visit(link);
};
</script>

<template>
    <div ref="containerRef" class="relative">
        <!-- Botão do Sino com Badge -->
        <button
            type="button"
            class="relative rounded p-2 text-slate-300 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/20"
            title="Notificações e Alertas Operacionais"
            @click.stop="toggleDropdown"
        >
            <GtemIcon name="notificacoes" class="h-[18px] w-[18px]" />

            <!-- Contador de Alertas -->
            <span
                v-if="unreadCount > 0"
                class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-black text-white ring-2 ring-[#0F2942] animate-pulse"
            >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
            <span
                v-else
                class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-emerald-400"
                title="Tudo em conformidade"
            />
        </button>

        <!-- Dropdown de Notificações -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="transform scale-95 opacity-0"
            enter-to-class="transform scale-100 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="transform scale-100 opacity-100"
            leave-to-class="transform scale-95 opacity-0"
        >
            <div
                v-if="isOpen"
                class="absolute right-0 mt-2 w-80 sm:w-96 rounded-xl border border-slate-200 bg-white shadow-2xl z-50 dark:border-slate-800 dark:bg-slate-900 overflow-hidden text-slate-800 dark:text-slate-100"
            >
                <!-- Cabeçalho -->
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-900/80">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                            Alertas do Sistema
                        </span>
                        <span
                            v-if="unreadCount > 0"
                            class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950 dark:text-rose-300"
                        >
                            {{ unreadCount }} pendente{{ unreadCount > 1 ? 's' : '' }}
                        </span>
                    </div>

                    <button
                        type="button"
                        class="rounded p-1 text-slate-400 hover:bg-slate-200 hover:text-slate-600 dark:hover:bg-slate-800"
                        @click="closeDropdown"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <!-- Lista de Notificações com Rolagem -->
                <div class="max-h-[360px] overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                    <div
                        v-for="item in items"
                        :key="item.id"
                        class="flex items-start gap-3 p-3.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer"
                        @click="navigateTo(item.link)"
                    >
                        <!-- Ícone com cor de severidade -->
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg mt-0.5"
                            :class="[
                                item.severidade === 'critico'
                                    ? 'bg-rose-100 text-rose-600 dark:bg-rose-950/80 dark:text-rose-400'
                                    : item.severidade === 'alerta'
                                    ? 'bg-amber-100 text-amber-600 dark:bg-amber-950/80 dark:text-amber-400'
                                    : 'bg-blue-100 text-blue-600 dark:bg-blue-950/80 dark:text-blue-400'
                            ]"
                        >
                            <GtemIcon v-if="getIcon(item.tipo)" :name="getIcon(item.tipo)!" class="h-4 w-4" />
                            <AlertTriangle v-else class="h-4 w-4" />
                        </div>

                        <!-- Conteúdo -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">
                                    {{ item.titulo }}
                                </h4>
                                <span class="shrink-0 text-[10px] font-semibold text-slate-400 dark:text-slate-500">
                                    {{ item.tempo }}
                                </span>
                            </div>

                            <p class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                {{ item.descricao }}
                            </p>

                            <div class="mt-1.5 flex items-center justify-between">
                                <span
                                    class="inline-flex items-center gap-1 text-[10px] font-semibold text-blue-600 hover:underline dark:text-blue-400"
                                >
                                    Verificar no módulo →
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Estado Vazio -->
                    <div
                        v-if="items.length === 0"
                        class="flex flex-col items-center justify-center px-4 py-8 text-center"
                    >
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400 mb-2">
                            <CheckCircle2 class="h-5 w-5" />
                        </div>
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-200">
                            Tudo em conformidade!
                        </p>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400 max-w-xs">
                            Não existem pendências críticas de CNH, cursos DETRAN, preventivas de óleo ou solicitações pendentes.
                        </p>
                    </div>
                </div>

                <!-- Rodapé -->
                <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-2 text-center text-[10px] font-medium text-slate-400 dark:border-slate-800 dark:bg-slate-900/40">
                    Monitoramento Operacional Contínuo • GTEM Pirapora
                </div>
            </div>
        </Transition>
    </div>
</template>
