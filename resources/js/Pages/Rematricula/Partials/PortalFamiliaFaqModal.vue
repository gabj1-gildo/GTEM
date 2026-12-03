<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    HelpCircle,
    Info,
    Mail,
    MapPin,
    Phone,
    ShieldAlert,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{
    show: boolean;
}>();

defineEmits<{
    (e: 'close'): void;
}>();

const page = usePage();
const instituicao = computed(() => (page.props as any).instituicao || {});
const telefone = computed(() => instituicao.value.telefone || '(38) 3749-6000');
const endereco = computed(() => instituicao.value.endereco || 'Rua Antônio Nascimento, 274 - Centro, Pirapora - MG');
const horario = computed(() => instituicao.value.horario_atendimento || 'Segunda a Sexta, das 07h às 13h e 14h às 17h');

const openFaq = ref<number | null>(0);

const faqs = [
    {
        q: '1. Quem tem direito ao transporte escolar público e gratuito em Pirapora?',
        a: 'Têm direito prioritário os estudantes residentes na zona rural ou em comunidades ribeirinhas que estejam matriculados na rede pública (municipal ou estadual) de Pirapora/MG, bem como estudantes da zona urbana que atendam aos critérios de distância mínima e zoneamento definidos pela SEMED.',
    },
    {
        q: '2. Como funciona a solicitação para mais de um filho (Regra dos Irmãos)?',
        a: 'Você não precisa preencher vários formulários! Pela Regra Familiar, ao informar o CPF do responsável e o Código Familiar, o sistema lista automaticamente todos os dependentes cadastrados sob a mesma guarda. O endereço residencial é atualizado uma única vez e um único protocolo oficial é emitido para toda a família.',
    },
    {
        q: '3. Onde encontro meu Código Familiar (GTEM-0000)?',
        a: 'O Código Familiar impresso (ex: GTEM-0042) consta no Termo de Transporte Escolar entregue pela secretaria da escola ou no comprovante emitido na última solicitação. Ele garante a privacidade e a segurança dos dados da sua família.',
    },
    {
        q: '4. Perdi meu Código Familiar ou meus dados não conferem. O que fazer?',
        a: 'Caso você tenha esquecido ou não localize seu código de acesso, entre em contato direto com a equipe de transporte da SEMED pelo telefone ' + telefone.value + ' ou dirija-se ao setor de Transporte Escolar no Centro de Pirapora com seu documento oficial com foto e certidão de nascimento dos dependentes para revalidação imediata.',
    },
    {
        q: '5. Mudei de casa ou meu filho mudou de escola. Como solicitar a nova rota?',
        a: 'No Passo 2 do portal, basta selecionar o novo bairro/comunidade e indicar a nova escola em que o estudante está matriculado. O sistema atualizará seu endereço residencial e direcionará a solicitação para os fiscais da SEMED validarem a capacidade do novo itinerário.',
    },
    {
        q: '6. Quando saberei se a solicitação da minha família foi aprovada?',
        a: 'O resultado da análise é emitido em até 5 dias úteis. Você pode consultar o andamento a qualquer momento pela aba "Acompanhar Protocolo" utilizando o número do protocolo ou o CPF do responsável legal.',
    },
];

const toggleFaq = (index: number) => {
    openFaq.value = openFaq.value === index ? null : index;
};
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-slate-950/70 backdrop-blur-sm animate-fade-in"
        @click.self="$emit('close')"
    >
        <div class="relative w-full max-w-3xl max-h-[95vh] sm:max-h-[90vh] flex flex-col rounded-2xl bg-white shadow-2xl border border-slate-200 dark:bg-slate-900 dark:border-slate-800 overflow-hidden">
            <!-- Cabeçalho -->
            <div class="flex items-center justify-between border-b border-slate-200/80 bg-slate-50/80 px-4 py-3 sm:px-6 sm:py-4 dark:border-slate-800 dark:bg-slate-850">
                <div class="flex items-center gap-2.5 sm:gap-3">
                    <div class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl bg-emerald-500/20 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border border-emerald-500/30 shrink-0">
                        <HelpCircle class="h-4 w-4 sm:h-5 sm:w-5" />
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-tight">
                            Central de Dúvidas
                        </h3>
                        <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                            Regras gerais do transporte escolar e atendimento familiar da SEMED.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    class="rounded-lg p-2 min-w-[40px] min-h-[40px] flex items-center justify-center text-slate-400 hover:bg-slate-200 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200 transition"
                    @click="$emit('close')"
                    aria-label="Fechar Dúvidas"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Corpo Accordion Touch-Friendly -->
            <div class="flex-1 overflow-y-auto p-3 sm:p-6 space-y-2.5 sm:space-y-3 bg-slate-50/50 dark:bg-slate-950/40">
                <div
                    v-for="(faq, idx) in faqs"
                    :key="idx"
                    class="rounded-xl border border-slate-200/80 bg-white transition shadow-2xs dark:border-slate-800 dark:bg-slate-900 overflow-hidden"
                >
                    <button
                        type="button"
                        class="w-full min-h-[48px] flex items-center justify-between p-3.5 sm:p-4 text-left font-bold text-xs sm:text-sm text-slate-900 dark:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 transition cursor-pointer"
                        @click="toggleFaq(idx)"
                    >
                        <span class="pr-2 leading-snug">{{ faq.q }}</span>
                        <ChevronUp v-if="openFaq === idx" class="h-4 w-4 text-slate-400 shrink-0" />
                        <ChevronDown v-else class="h-4 w-4 text-slate-400 shrink-0" />
                    </button>
                    <div
                        v-if="openFaq === idx"
                        class="p-3.5 sm:p-4 pt-0 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed border-t border-slate-100 dark:border-slate-800/60 bg-slate-50/50 dark:bg-slate-850/30"
                    >
                        {{ faq.a }}
                    </div>
                </div>

                <!-- Box de Contato Direto -->
                <div class="rounded-xl border border-blue-200 bg-blue-50/80 p-4 text-xs text-blue-950 dark:border-blue-900/40 dark:bg-blue-950/30 dark:text-blue-200 space-y-2 mt-4">
                    <div class="font-bold flex items-center gap-2">
                        <Phone class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                        Precisa de atendimento presencial ou suporte técnico?
                    </div>
                    <p class="text-[11px] leading-relaxed">
                        A equipe de transporte da SEMED está disponível na <strong>{{ endereco }}</strong>, de {{ horario }}.
                        Atendimento telefônico direto pelo <strong>{{ telefone }}</strong>.
                    </p>
                </div>
            </div>

            <!-- Rodapé -->
            <div class="border-t border-slate-200/80 bg-slate-50 px-6 py-3.5 text-right dark:border-slate-800 dark:bg-slate-850">
                <button
                    type="button"
                    class="rounded-lg bg-[#0F2942] px-4 py-2 text-xs font-bold text-white hover:bg-[#163D63] transition shadow-xs"
                    @click="$emit('close')"
                >
                    Entendi
                </button>
            </div>
        </div>
    </div>
</template>

