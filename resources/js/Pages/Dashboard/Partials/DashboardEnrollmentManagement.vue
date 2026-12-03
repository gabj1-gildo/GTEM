<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ExternalLink, FileText } from 'lucide-vue-next';
</script>

<template>
    <div class="h-full rounded-md border border-slate-200/90 bg-white p-6 shadow-[0_1px_3px_rgba(0,0,0,0.04)] dark:border-slate-800 dark:bg-slate-900 flex flex-col justify-between">
        <!-- Cabeçalho da Seção (Dentro do Card) -->
        <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">
                Gestão de matrículas
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Acompanhe as solicitações e a documentação dos estudantes.
            </p>
        </div>

        <!-- Links Rápidos de Ação -->
        <div class="divide-y divide-slate-100 dark:divide-slate-800 my-auto">
            <!-- 1. Analisar Solicitações -->
            <Link
                :href="route('admin.rematriculas.index')"
                class="flex items-center justify-between py-3.5 text-sm font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition group"
            >
                <span class="group-hover:underline">Analisar solicitações</span>
                <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
            </Link>

            <!-- 2. Consultar Rematrículas -->
            <Link
                :href="route('admin.rematriculas.index')"
                class="flex items-center justify-between py-3.5 text-sm font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition group"
            >
                <span class="group-hover:underline">Consultar rematrículas</span>
                <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
            </Link>

            <!-- 3. Acessar Portal da Família -->
            <a
                :href="route('rematricula.index')"
                target="_blank"
                class="flex items-center justify-between py-3.5 text-sm font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition group"
            >
                <span class="group-hover:underline">Acessar Portal da Família</span>
                <ExternalLink class="h-4 w-4" />
            </a>
        </div>

        <!-- Card Destaque de Documentação -->
        <Link
            :href="route('alunos.index')"
            class="flex items-center gap-3.5 rounded border border-slate-200/80 bg-slate-50/90 p-3.5 transition hover:bg-slate-100 hover:border-slate-300 dark:border-slate-700/80 dark:bg-slate-800/60 dark:hover:bg-slate-800 cursor-pointer group"
        >
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded bg-white border border-slate-200 text-slate-700 shadow-2xs dark:border-slate-700 dark:bg-slate-700 dark:text-slate-200 group-hover:text-blue-600">
                <FileText class="h-5 w-5" />
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400">
                    Documentação
                </h4>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                    Consulte os termos e documentos das matrículas.
                </p>
            </div>
        </Link>
    </div>
</template>
