<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    Bus,
    CheckCircle2,
    Eye,
    EyeOff,
    Lock,
    Phone,
    Shield,
    ShieldCheck,
    User,
    UserCheck,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    token: string;
    email: string;
    name?: string | null;
    role: string;
    expires_at: string;
}>();

const showPassword = ref(false);

const form = useForm({
    name: props.name || '',
    cpf: '',
    telefone: '',
    password: '',
    password_confirmation: '',
});

const roleLabel = computed(() => {
    switch (props.role) {
        case 'admin':
            return { title: 'Administrador Geral', desc: 'Acesso total de gestão e auditoria', color: 'rose' };
        case 'gestor_frota':
            return { title: 'Gestor de Frota', desc: 'Controle de veículos, manutenções e motoristas', color: 'amber' };
        case 'atendente':
            return { title: 'Atendente de Matrícula', desc: 'Gestão de estudantes, termos e rotas', color: 'blue' };
        case 'motorista':
            return { title: 'Motorista Escolar', desc: 'Escalas, abastecimentos e operação de rota', color: 'emerald' };
        case 'monitor':
            return { title: 'Monitor de Transporte', desc: 'Controle de frequência e chamada diária', color: 'emerald' };
        default:
            return { title: props.role, desc: 'Operador do sistema', color: 'indigo' };
    }
});

const submit = () => {
    form.post(route('convite.store', props.token));
};
</script>

<template>
    <Head title="Ativação de Conta — GTEM Pirapora" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-100 p-4 sm:p-6 lg:p-8 dark:bg-slate-950">
        <!-- Barra decorativa sutil de topo -->
        <div class="fixed inset-x-0 top-0 h-1.5 bg-[#0F2942]" />

        <!-- Card / Modal Centralizado de Ativação -->
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/50 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
            <!-- Faixa Temática do Transporte Escolar -->
            <div class="flex h-2.5 w-full">
                <div class="w-2/3 bg-[#0F2942]" />
                <div class="w-1/3 bg-amber-400" />
            </div>

            <!-- Cabeçalho do Modal -->
            <div class="border-b border-slate-100 p-6 text-center dark:border-slate-800">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#0F2942] text-amber-400 shadow-md ring-4 ring-amber-400/20">
                    <UserCheck class="h-7 w-7" />
                </div>

                <div class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse" />
                    <span>Prefeitura Municipal de Pirapora / MG • SEMED</span>
                </div>

                <h1 class="mt-2.5 text-xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                    Ativação de Operador — GTEM
                </h1>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Definição de credenciais de acesso por convite oficial
                </p>
            </div>

            <!-- Corpo do Modal -->
            <div class="p-6 sm:p-8 space-y-5">
                <!-- Box do Convite -->
                <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-4 text-xs dark:border-slate-800 dark:bg-slate-800/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-400">
                                E-mail Convidado
                            </span>
                            <p class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                {{ email }}
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="rounded bg-[#0F2942] px-2.5 py-1 text-xs font-bold text-amber-400">
                                {{ roleLabel.title }}
                            </span>
                            <p class="mt-1 text-[10px] text-slate-400">
                                Válido até {{ expires_at }}
                            </p>
                        </div>
                    </div>
                </div>

                <form class="space-y-4" @submit.prevent="submit">
                    <!-- Nome -->
                    <div class="space-y-1.5">
                        <label for="name" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                            <User class="h-3.5 w-3.5 text-slate-400" />
                            <span>Nome Completo *</span>
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Seu nome completo"
                            class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-xs text-slate-900 placeholder-slate-400 transition focus:border-[#0F2942] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F2942]/15 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500"
                            :class="{ 'border-rose-500': form.errors.name }"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <!-- Grid: CPF e Telefone -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="cpf" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                <ShieldCheck class="h-3.5 w-3.5 text-slate-400" />
                                <span>CPF (Opcional)</span>
                            </label>
                            <input
                                id="cpf"
                                v-model="form.cpf"
                                type="text"
                                placeholder="000.000.000-00"
                                class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-xs text-slate-900 placeholder-slate-400 transition focus:border-[#0F2942] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F2942]/15 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500"
                                :class="{ 'border-rose-500': form.errors.cpf }"
                            />
                            <InputError :message="form.errors.cpf" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="telefone" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                <Phone class="h-3.5 w-3.5 text-slate-400" />
                                <span>Telefone / WhatsApp</span>
                            </label>
                            <input
                                id="telefone"
                                v-model="form.telefone"
                                type="text"
                                placeholder="(38) 99999-9999"
                                class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-xs text-slate-900 placeholder-slate-400 transition focus:border-[#0F2942] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F2942]/15 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500"
                                :class="{ 'border-rose-500': form.errors.telefone }"
                            />
                            <InputError :message="form.errors.telefone" />
                        </div>
                    </div>

                    <!-- Grid: Senha e Confirmação -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="password" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                <Lock class="h-3.5 w-3.5 text-slate-400" />
                                <span>Definir Senha *</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    placeholder="Mínimo 8 caracteres"
                                    class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 pr-10 text-xs text-slate-900 placeholder-slate-400 transition focus:border-[#0F2942] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F2942]/15 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500"
                                    :class="{ 'border-rose-500': form.errors.password }"
                                />
                                <button
                                    type="button"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
                                    tabindex="-1"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <InputError :message="form.errors.password" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="password_confirmation" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                <Lock class="h-3.5 w-3.5 text-slate-400" />
                                <span>Confirmar Senha *</span>
                            </label>
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                placeholder="Repita sua senha"
                                class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-xs text-slate-900 placeholder-slate-400 transition focus:border-[#0F2942] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F2942]/15 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500"
                                :class="{ 'border-rose-500': form.errors.password_confirmation }"
                            />
                            <InputError :message="form.errors.password_confirmation" />
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="mt-2 flex w-full items-center justify-center gap-2 rounded-lg bg-[#0F2942] py-2.5 text-xs font-bold text-white shadow-md shadow-[#0F2942]/20 transition hover:bg-[#163D63] focus:outline-none focus:ring-2 focus:ring-[#0F2942]/30 disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        <span v-if="form.processing">Ativando conta...</span>
                        <span v-else>Concluir Cadastro & Acessar o GTEM</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400 space-y-1">
            <p class="font-medium">
                Prefeitura Municipal de Pirapora / MG • Secretaria Municipal de Educação
            </p>
            <p class="text-[11px] text-slate-400 dark:text-slate-500">
                GTEM — Sistema de Gestão do Transporte Escolar Municipal © {{ new Date().getFullYear() }}
            </p>
        </div>
    </div>
</template>
