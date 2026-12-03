<script setup lang="ts">
import AppSidebar from '@/Components/AppSidebar.vue';
import AppTopBar from '@/Components/AppTopBar.vue';
import BaseToast from '@/Components/BaseToast.vue';
import { ref } from 'vue';

const isSidebarOpen = ref(false);
</script>

<template>
    <div class="flex h-screen flex-col overflow-hidden bg-[#F8FAFC] font-sans text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-100 print:block print:h-auto print:overflow-visible print:bg-white print:text-slate-900">
        <!-- Toast Global de Notificações / Erros Diretos -->
        <BaseToast />

        <!-- 1. Barra Superior Full-Width (Navy Blue Escuro do GTEM) -->
        <AppTopBar @toggle-sidebar="isSidebarOpen = !isSidebarOpen" />

        <!-- 2. Linha de Destaque Verde Vibrante (Identidade Institucional GTEM) -->
        <div class="h-[3px] w-full bg-emerald-500 shrink-0 print:hidden" />

        <!-- 3. Corpo: Sidebar à Esquerda + Conteúdo Principal à Direita -->
        <div class="flex flex-1 min-h-0 overflow-hidden print:block print:overflow-visible">
            <!-- Barra Lateral Retrátil com Sanfona Exclusiva -->
            <AppSidebar
                :is-open="isSidebarOpen"
                @close="isSidebarOpen = false"
            />

            <!-- Área de Conteúdo Principal com Rolagem Própria -->
            <div class="flex min-w-0 flex-1 flex-col overflow-y-auto custom-scrollbar print:block print:h-auto print:overflow-visible">
                <!-- Cabeçalho Opcional de Slot -->
                <header
                    v-if="$slots.header"
                    class="border-b border-slate-200/80 bg-white/80 px-6 py-2.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/80 sm:px-8 print:hidden"
                >
                    <div class="mx-auto max-w-7xl">
                        <slot name="header" />
                    </div>
                </header>

                <!-- Conteúdo da Página -->
                <main class="flex-1 px-5 pb-5 pt-3 sm:px-7 sm:pb-7 sm:pt-4 lg:px-8 lg:pb-8 lg:pt-4 print:p-0">
                    <div class="mx-auto max-w-7xl print:max-w-none">
                        <slot />
                    </div>
                </main>

                <!-- Rodapé Institucional Padronizado (SEMED + IFNMG) -->
                <footer class="mt-auto border-t border-slate-200/80 bg-white/60 px-6 sm:px-8 py-3.5 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2 dark:border-slate-800 dark:bg-slate-900/40 dark:text-slate-400 print:hidden">
                    <div class="flex items-center gap-1.5 font-medium">
                        <span class="font-bold text-slate-700 dark:text-slate-200">GTEM</span>
                        <span>•</span>
                        <span>Sistema de Gestão do Transporte Escolar</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-slate-500 dark:text-slate-400">
                        <span class="font-medium text-slate-700 dark:text-slate-300">Prefeitura de Pirapora • SEMED</span>
                        <span class="text-slate-300 dark:text-slate-700">|</span>
                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">IFNMG • Campus Pirapora</span>
                    </div>
                </footer>
            </div>
        </div>
    </div>
</template>
