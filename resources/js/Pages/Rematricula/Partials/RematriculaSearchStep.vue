<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import type { RematriculaSearchPayload } from '@/types/rematricula';
import { usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    CreditCard,
    HelpCircle,
    Info,
    Key,
    Lock,
    MapPin,
    ShieldCheck,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

const props = defineProps<{
    loading: boolean;
    errorMessage: string | null;
}>();

const emit = defineEmits<{
    (e: 'search', payload: RematriculaSearchPayload): void;
}>();

const page = usePage();
const instituicao = computed(() => (page.props as any).instituicao || {});
const telefone = computed(() => instituicao.value.telefone || '(38) 3749-6000');

const showCodeHelp = ref(false);

const form = reactive<RematriculaSearchPayload>({
    cpf: '',
    codigo_acesso: '',
});

// Máscara e higienização de CPF
const onCpfInput = (val: string | number) => {
    let clean = String(val).replace(/\D/g, '').slice(0, 11);
    if (clean.length > 9) {
        clean = clean.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
    } else if (clean.length > 6) {
        clean = clean.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
    } else if (clean.length > 3) {
        clean = clean.replace(/(\d{3})(\d{1,3})/, '$1.$2');
    }
    form.cpf = clean;
};

// Formatação amigável do Código Familiar GTEM-0000 (permitindo apagar com Backspace sem travar)
const onCodeInput = (val: string | number) => {
    const str = String(val).toUpperCase().trim();
    if (str === '' || str === 'GTEM' || str === 'GTEM-') {
        form.codigo_acesso = '';
        return;
    }

    if (/^\d+$/.test(str)) {
        form.codigo_acesso = 'GTEM-' + str.slice(0, 4);
        return;
    }

    if (str.startsWith('GTEM-')) {
        const digits = str.slice(5).replace(/\D/g, '').slice(0, 4);
        form.codigo_acesso = digits.length > 0 ? 'GTEM-' + digits : '';
        return;
    }

    form.codigo_acesso = str.replace(/[^A-Z0-9-]/g, '').slice(0, 12);
};

const isFormValid = computed(() => {
    const rawCpf = form.cpf.replace(/\D/g, '');
    const code = form.codigo_acesso.trim();
    return rawCpf.length === 11 && code.length >= 4;
});

const handleSubmit = () => {
    if (isFormValid.value && !props.loading) {
        let codigo = form.codigo_acesso.trim().toUpperCase();
        if (/^\d{1,4}$/.test(codigo)) {
            codigo = 'GTEM-' + codigo.padStart(4, '0');
        } else if (/^GTEM-\d{1,4}$/.test(codigo)) {
            const digits = codigo.replace(/\D/g, '').padStart(4, '0').slice(-4);
            codigo = 'GTEM-' + digits;
        }

        emit('search', {
            cpf: form.cpf,
            codigo_acesso: codigo,
        });
    }
};
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start w-full max-w-full overflow-hidden">
        <!-- Coluna do Formulário de Identificação -->
        <div class="order-1 lg:order-2 lg:col-span-7 w-full max-w-full">
            <div class="rounded-xl border border-slate-200/90 bg-white p-4 sm:p-8 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden">
                <!-- Cabeçalho do Formulário -->
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3 sm:pb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#0F2942] text-white dark:bg-slate-800 dark:text-emerald-400 shadow-2xs">
                            <Lock class="h-4 w-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-tight truncate">
                                Autenticação do Responsável Legal
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Informe o CPF do responsável e o Código Familiar para consultar seus dependentes e solicitações.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Formulário de Identificação Cadastral (duas informações cadastrais: CPF e Código Familiar) -->
                <form @submit.prevent="handleSubmit" class="space-y-4 sm:space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <!-- Informação Cadastral 1: CPF do Responsável -->
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                                <CreditCard class="h-3.5 w-3.5 text-slate-500" />
                                1. CPF do Responsável Legal *
                            </label>
                            <BaseInput
                                :model-value="form.cpf"
                                placeholder="000.000.000-00"
                                inputmode="numeric"
                                autocomplete="off"
                                required
                                @update:model-value="onCpfInput"
                            />
                            <span class="text-[11px] text-slate-400">Pai, mãe ou responsável legal cadastrado</span>
                        </div>

                        <!-- Informação Cadastral 2: Código Familiar (GTEM-0000) -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                                    <Key class="h-3.5 w-3.5 text-slate-500" />
                                    2. Código Familiar (GTEM) *
                                </label>
                                <button
                                    type="button"
                                    class="text-[11px] text-blue-600 dark:text-blue-400 hover:underline flex items-center gap-0.5 font-medium py-0.5"
                                    @click="showCodeHelp = !showCodeHelp"
                                >
                                    <HelpCircle class="h-3 w-3" />
                                    Onde encontrar?
                                </button>
                            </div>
                            <BaseInput
                                :model-value="form.codigo_acesso"
                                placeholder="Ex: GTEM-0042"
                                inputmode="numeric"
                                autocapitalize="characters"
                                required
                                @update:model-value="onCodeInput"
                            />
                            <span class="text-[11px] text-slate-400">Digite os 4 números do código (ex: 0042)</span>
                        </div>
                    </div>

                    <!-- Caixa de Ajuda sobre o Código Familiar -->
                    <div
                        v-if="showCodeHelp"
                        class="rounded-lg border border-amber-200 bg-amber-50/70 p-3.5 text-xs text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/20 dark:text-amber-200 space-y-1 animate-fade-in"
                    >
                        <strong class="font-bold block flex items-center gap-1.5">
                            <Info class="h-4 w-4 text-amber-600" />
                            Onde localizar o Código Familiar (GTEM-0000)?
                        </strong>
                        <p class="leading-relaxed">
                            O Código Familiar consta no Termo de Transporte Escolar entregue pela escola/SEMED ou no comprovante da última rematrícula. Caso não localize, solicite à SEMED pelo telefone <strong>{{ telefone }}</strong>.
                        </p>
                    </div>

                    <!-- Mensagem de Erro de Validação -->
                    <div
                        v-if="errorMessage"
                        class="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400 mt-0.5" />
                        <div>
                            <strong class="font-bold block">Não foi possível validar o acesso</strong>
                            <span>{{ errorMessage }}</span>
                        </div>
                    </div>

                    <!-- Ação Principal Touch-Friendly -->
                    <div class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-3">
                        <div class="flex items-center gap-1.5 text-xs text-slate-400 order-2 sm:order-1">
                            <ShieldCheck class="h-4 w-4 text-emerald-600" />
                            <span>Acesso protegido contra tentativas indevidas (LGPD)</span>
                        </div>

                        <BaseButton
                            variant="primary"
                            type="submit"
                            class="w-full sm:w-auto px-5 py-3 min-h-[48px] font-bold shadow-xs text-xs sm:text-sm order-1 sm:order-2 cursor-pointer"
                            :loading="loading"
                            :disabled="!isFormValid"
                        >
                            <UserCheck class="mr-2 h-4 w-4 shrink-0" />
                            <span>Consultar Dependentes</span>
                        </BaseButton>
                    </div>
                </form>
            </div>
        </div>

        <!-- Coluna de Diretrizes Institucionais -->
        <div class="order-2 lg:order-1 lg:col-span-5 space-y-6 w-full max-w-full">
            <div class="rounded-xl border border-slate-200/90 bg-white p-4 sm:p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-4 sm:space-y-5 w-full max-w-full overflow-hidden">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3 sm:pb-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Diretrizes Oficiais</span>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mt-0.5">
                        Orientações para o Acesso Familiar
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                        Em conformidade com a LGPD e os critérios de atendimento da Secretaria Municipal de Educação de Pirapora/MG.
                    </p>
                </div>

                <ul class="space-y-3.5 sm:space-y-4 text-xs text-slate-600 dark:text-slate-300">
                    <li class="flex items-start gap-3">
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 font-bold border border-emerald-200 dark:border-emerald-800">
                            <Users class="h-4 w-4" />
                        </div>
                        <div>
                            <strong class="font-bold text-slate-800 dark:text-slate-100 block">Regra dos Irmãos</strong>
                            <span class="leading-relaxed text-slate-500 dark:text-slate-400">
                                Pais e responsáveis por múltiplos dependentes renovam a vaga de todos os filhos com uma única solicitação, garantindo prioridade no mesmo itinerário escolar.
                            </span>
                        </div>
                    </li>

                    <li class="flex items-start gap-3">
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400 font-bold border border-blue-200 dark:border-blue-800">
                            <Key class="h-4 w-4" />
                        </div>
                        <div>
                            <strong class="font-bold text-slate-800 dark:text-slate-100 block">Código Familiar (GTEM-0000)</strong>
                            <span class="leading-relaxed text-slate-500 dark:text-slate-400">
                                Credencial única de 4 dígitos entregue no Termo de Transporte Escolar ou emitida pela SEMED, garantindo privacidade sem exigir múltiplos cadastros.
                            </span>
                        </div>
                    </li>

                    <li class="flex items-start gap-3">
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-400 font-bold border border-purple-200 dark:border-purple-800">
                            <MapPin class="h-4 w-4" />
                        </div>
                        <div>
                            <strong class="font-bold text-slate-800 dark:text-slate-100 block">Zoneamento & Endereço</strong>
                            <span class="leading-relaxed text-slate-500 dark:text-slate-400">
                                Caso a família tenha mudado de fazenda, comunidade ou bairro, a atualização de endereço é feita na próxima etapa e validada pela equipe de tráfego.
                            </span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>
