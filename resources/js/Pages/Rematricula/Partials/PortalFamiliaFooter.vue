<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Building2, Clock, Mail, MapPin, Phone, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const instituicao = computed(() => (page.props as any).instituicao || {});
const orgao = computed(() => instituicao.value.orgao || 'Prefeitura Municipal de Pirapora');
const secretaria = computed(() => instituicao.value.secretaria || 'Secretaria Municipal de Educação (SEMED)');
const telefone = computed(() => instituicao.value.telefone || '(38) 3749-6000');
const endereco = computed(() => instituicao.value.endereco || 'Rua Antônio Nascimento, 274 - Centro, Pirapora - MG');
const email = computed(() => instituicao.value.email || 'transporte.escolar@pirapora.mg.gov.br');
const horario = computed(() => instituicao.value.horario_atendimento || 'Segunda a Sexta, das 07h às 13h e 14h às 17h');
const parceiro = computed(() => instituicao.value.parceiro_ensino || 'IFNMG - Campus Pirapora');
</script>

<template>
    <footer class="mt-auto border-t border-slate-200/80 bg-slate-900 text-slate-300 dark:border-slate-800 transition-colors print:hidden w-full max-w-full overflow-x-hidden">
        <!-- Barra de Destaque Superior -->
        <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-amber-400 to-sky-500" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:py-10 sm:px-6 lg:px-8 w-full">
            <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
                <!-- Coluna 1: Identidade e Missão -->
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <img
                            src="/logo.png"
                            alt="Logo GTEM"
                            class="h-10 w-10 object-contain rounded-lg bg-white/10 p-1 border border-white/20 shrink-0"
                        />
                        <div>
                            <h3 class="text-base font-extrabold text-white tracking-wide">GTEM PIRAPORA</h3>
                            <p class="text-xs text-amber-300 font-semibold">Portal da Família • Transporte Escolar</p>
                        </div>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-400">
                        Sistema oficial de gestão, rematrícula familiar e acompanhamento de rotas do transporte escolar dos estudantes da rede municipal e estadual de Pirapora/MG.
                    </p>
                    <div class="inline-flex items-center gap-1.5 rounded-xl sm:rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-[11px] font-medium text-emerald-300 leading-snug">
                        <ShieldCheck class="h-3.5 w-3.5 text-emerald-400 shrink-0" />
                        <span>Ambiente Oficial e Seguro • Lei Geral de Proteção de Dados (LGPD)</span>
                    </div>
                </div>

                <!-- Coluna 2: Dados de Atendimento SEMED (.env) -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-100 flex items-center gap-2">
                        <Building2 class="h-4 w-4 text-emerald-400" />
                        Atendimento Presencial & Suporte
                    </h4>
                    <ul class="space-y-2 text-xs text-slate-300">
                        <li class="flex items-start gap-2">
                            <MapPin class="h-4 w-4 text-amber-400 shrink-0 mt-0.5" />
                            <span><strong>Endereço:</strong> {{ endereco }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <Clock class="h-4 w-4 text-sky-400 shrink-0" />
                            <span><strong>Horário:</strong> {{ horario }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <Phone class="h-4 w-4 text-emerald-400 shrink-0" />
                            <span><strong>Telefone:</strong> <a :href="`tel:${telefone.replace(/\D/g, '')}`" class="hover:text-emerald-300 underline font-semibold">{{ telefone }}</a></span>
                        </li>
                        <li class="flex items-center gap-2">
                            <Mail class="h-4 w-4 text-purple-400 shrink-0" />
                            <span><strong>E-mail:</strong> <a :href="`mailto:${email}`" class="hover:text-purple-300 underline">{{ email }}</a></span>
                        </li>
                    </ul>
                </div>

                <!-- Coluna 3: Órgãos e Parcerias Institucionais -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-100">
                        Instituições Parceiras
                    </h4>
                    <div class="space-y-2 rounded-xl bg-slate-800/80 p-4 border border-slate-700/60 text-xs">
                        <div class="font-bold text-white">{{ orgao }}</div>
                        <div class="text-slate-300 font-medium">{{ secretaria }}</div>
                        <div class="pt-2 border-t border-slate-700/60 text-[11px] text-amber-300 font-semibold flex items-center gap-1.5">
                            <span class="inline-block h-2 w-2 rounded-full bg-emerald-400"></span>
                            Desenvolvimento & Parceria: {{ parceiro }}
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500">
                        Pirapora - Minas Gerais • Todos os direitos reservados.
                    </p>
                </div>
            </div>

            <!-- Faixa Inferior de Copyright -->
            <div class="mt-8 border-t border-slate-800 pt-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <span>© {{ new Date().getFullYear() }} {{ orgao }} — GTEM Pirapora</span>
                <span class="text-slate-400 font-medium">Gestão Inteligente e Transparente da Frota Escolar</span>
            </div>
        </div>
    </footer>
</template>

