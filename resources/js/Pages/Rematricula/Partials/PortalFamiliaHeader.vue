<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Bus, HelpCircle, Lock, Phone, Route } from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits<{
    (e: 'open-faq'): void;
    (e: 'open-routes'): void;
}>();

const page = usePage();
const instituicao = computed(() => (page.props as any).instituicao || {});
const telefone = computed(() => instituicao.value.telefone || '(38) 3749-6000');
const orgao = computed(() => instituicao.value.orgao || 'Prefeitura Municipal de Pirapora');
const secretaria = computed(() => instituicao.value.secretaria || 'Secretaria Municipal de Educação (SEMED)');
</script>

<template>
    <header class="sticky top-0 z-40 w-full max-w-full overflow-x-hidden border-b border-slate-800 bg-[#0F2942]/95 backdrop-blur-md shadow-md transition-all">
        <!-- Barra de Destaque Superior com Gradiente da Identidade GTEM -->
        <div class="h-1 w-full bg-gradient-to-r from-amber-400 via-emerald-400 to-sky-400" />

        <div class="mx-auto flex h-16 sm:h-18 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <!-- Lado Esquerdo: Marca Oficial GTEM com Novo Logo + Brasão Municipal -->
            <div class="flex items-center gap-3 min-w-0">
                <Link :href="route('rematricula.index')" class="flex items-center gap-2.5 sm:gap-3 group focus:outline-none focus:ring-2 focus:ring-emerald-400 rounded-lg p-0.5 min-w-0">
                    <!-- Logo Oficial GTEM do Ônibus Tecnológico -->
                    <div class="relative flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white/10 p-1 border border-white/20 shadow-inner group-hover:scale-105 group-hover:border-amber-400/60 transition-transform">
                        <img
                            src="/logo.png"
                            alt="Logo GTEM"
                            class="h-full w-full object-contain drop-shadow"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                        />
                        <Bus class="hidden h-5 w-5 sm:h-6 sm:w-6 text-amber-400" />
                    </div>

                    <div class="flex flex-col min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-lg sm:text-xl font-black tracking-wider text-white">GTEM</span>
                            <span class="rounded bg-amber-400/20 px-1.5 py-0.5 text-[10px] font-bold text-amber-300 border border-amber-400/30 shrink-0">
                                Família
                            </span>
                        </div>
                        <span class="text-[10px] sm:text-[11px] font-medium text-slate-300 leading-tight truncate">
                            Transporte Escolar Municipal
                        </span>
                    </div>
                </Link>

                <!-- Divisor Vertical Elegante -->
                <div class="hidden sm:block h-8 w-px bg-white/15 mx-1" />

                <!-- Identificação Institucional Oficial -->
                <div class="hidden md:flex flex-col">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-200 leading-none">
                        {{ orgao }}
                    </span>
                    <span class="text-[10px] text-slate-400 font-medium leading-tight mt-0.5">
                        {{ secretaria }}
                    </span>
                </div>
            </div>

            <!-- Lado Direito: Ações Rápidas (Desktop: Linhas, Dúvidas e Telefone | Mobile: Acesso SEMED sem apertar a barra) -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <!-- Atalho Consulta de Linhas (Desktop) -->
                <button
                    type="button"
                    class="hidden lg:inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-300 hover:text-white hover:bg-white/10 transition cursor-pointer"
                    @click="$emit('open-routes')"
                    title="Consultar linhas e bairros atendidos"
                >
                    <Route class="h-4 w-4 text-amber-400" />
                    <span>Linhas & Rotas</span>
                </button>

                <!-- Atalho FAQ / Dúvidas (Desktop) -->
                <button
                    type="button"
                    class="hidden sm:inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-300 hover:text-white hover:bg-white/10 transition cursor-pointer"
                    @click="$emit('open-faq')"
                    title="Perguntas frequentes e canais de ajuda"
                >
                    <HelpCircle class="h-4 w-4 text-emerald-400" />
                    <span>Dúvidas</span>
                </button>

                <!-- Telefone Suporte (Desktop) -->
                <a
                    :href="`tel:${telefone.replace(/\D/g, '')}`"
                    class="hidden md:inline-flex items-center gap-1.5 rounded-lg border border-white/10 bg-white/5 px-2.5 py-1.5 text-xs text-slate-200 hover:bg-white/10 transition"
                    title="Ligar para o Atendimento SEMED"
                >
                    <Phone class="h-3.5 w-3.5 text-emerald-400 animate-pulse" />
                    <span class="font-semibold">{{ telefone }}</span>
                </a>

                <!-- Acesso Servidor / SEMED -->
                <Link
                    :href="route('login')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-amber-400/40 bg-amber-400/10 px-2.5 sm:px-3 py-1.5 text-xs font-bold text-amber-300 hover:bg-amber-400 hover:text-slate-950 transition shadow-xs"
                    title="Painel restrito a coordenadores, fiscais, motoristas e monitores"
                >
                    <Lock class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">Acesso </span><span>SEMED</span>
                </Link>
            </div>
        </div>
    </header>
</template>

