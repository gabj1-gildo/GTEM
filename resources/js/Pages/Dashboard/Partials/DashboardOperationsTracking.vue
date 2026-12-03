<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Bus,
    Calendar,
    CheckSquare,
    Fuel,
    GraduationCap,
    Map,
    Users,
    Wrench,
} from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<any>();
const role = computed(() => page.props.auth?.user?.role || 'admin');
</script>

<template>
    <div class="h-full rounded-md border border-slate-200/90 bg-white p-6 shadow-[0_1px_3px_rgba(0,0,0,0.04)] dark:border-slate-800 dark:bg-slate-900 flex flex-col justify-between">
        <!-- Cabeçalho da Seção (Dentro do Card) -->
        <div class="flex items-start justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                    Acompanhamento da operação
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Consulte as informações e atalhos da sua rotina.
                </p>
            </div>
        </div>

        <!-- CASO 1: GESTOR DE FROTA -->
        <div v-if="role === 'gestor_frota'" class="divide-y divide-slate-100 dark:divide-slate-800 flex-1 flex flex-col justify-around">
            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <Bus class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Frota e disponibilidade
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Status operacional, odômetros e documentação dos veículos
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('veiculos.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Consultar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <Wrench class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Manutenção & radar de óleo
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Preventivas por KM, ordens de serviço e despesas mecânicas
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('manutencoes.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Consultar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <Fuel class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Abastecimento & combustível
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Controle de notas, consumo médio (KM/L) e volume abastecido
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('abastecimentos.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Consultar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>
        </div>

        <!-- CASO 2: MOTORISTA -->
        <div v-else-if="role === 'motorista'" class="divide-y divide-slate-100 dark:divide-slate-800 flex-1 flex flex-col justify-around">
            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <CheckSquare class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Chamada e frequência
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Registro de embarque dos passageiros da sua linha
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('frequencia.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Registrar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <Calendar class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Minhas escalas de trabalho
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Grade mensal, itinerários e condutores substitutos
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('planejamento-escalas.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Ver Escala</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <Wrench class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Manutenções do veículo vinculado
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Histórico e alertas mecânicos do veículo da sua escala
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('manutencoes.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Consultar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>
        </div>

        <!-- CASO 3: MONITOR -->
        <div v-else-if="role === 'monitor'" class="divide-y divide-slate-100 dark:divide-slate-800 flex-1 flex flex-col justify-around">
            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <CheckSquare class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Chamada e frequência
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Acompanhamento diário de embarque e justificativas de faltas
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('frequencia.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Registrar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <GraduationCap class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Passageiros vinculados
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Estudantes com vaga ativa nas suas rotas
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('alunos.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Ver Alunos</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>
        </div>

        <!-- CASO 4: ADMIN E ATENDENTE ADMINISTRATIVO -->
        <div v-else class="divide-y divide-slate-100 dark:divide-slate-800 flex-1 flex flex-col justify-around">
            <!-- 1. Rotas e Itinerários -->
            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <Map class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Rotas e itinerários
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Linhas, comunidades e pontos de embarque
                        </p>
                    </div>
                </div>

                <Link
                    :href="route('linhas.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Consultar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <!-- 2. Frota e Manutenção -->
            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <Bus class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Frota e manutenção
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Disponibilidade, histórico e ordens de serviço
                        </p>
                    </div>
                </div>

                <Link
                    :href="route('veiculos.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Consultar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <!-- 3. Chamada e Frequência -->
            <div class="flex items-center justify-between py-4.5 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <Users class="h-5 w-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Chamada e frequência
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Registros de embarque e acompanhamento dos alunos
                        </p>
                    </div>
                </div>

                <Link
                    :href="route('frequencia.index')"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 transition"
                >
                    <span>Consultar</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>
        </div>
    </div>
</template>
