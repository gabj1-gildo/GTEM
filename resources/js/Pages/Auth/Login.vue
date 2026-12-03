<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, ShieldAlert } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import RotaAuthSceneLayout from './Partials/RotaAuthSceneLayout.vue';

defineProps<{
    canResetPassword?: boolean;
    status?: string;
}>();

const page = usePage();
const flashSuccess = computed(() => (page.props as any).flash?.success);
const flashError = computed(() => (page.props as any).flash?.error);

const showPassword = ref(false);
const isFastBus = ref(false);

const greeting = computed(() => {
    const hr = new Date().getHours();
    const period = hr < 12 ? 'Bom dia' : hr < 18 ? 'Boa tarde' : 'Boa noite';
    return `${period}! Acesse o transporte escolar municipal.`;
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    isFastBus.value = true;
    form.post(route('login'), {
        onFinish: () => {
            form.reset('password');
            setTimeout(() => {
                isFastBus.value = false;
            }, 5000);
        },
        onError: () => {
            isFastBus.value = false;
        },
    });
};
</script>

<template>
    <Head title="RotaEscolar — GTEM Pirapora" />

    <RotaAuthSceneLayout :fast-bus="isFastBus" @submit="submit">
        <h1>Entrar no sistema</h1>
        <p class="sub">{{ greeting }}</p>

        <!-- Campo E-mail -->
        <div class="field">
            <label for="email">E-mail institucional</label>
            <input
                id="email"
                v-model="form.email"
                type="email"
                required
                autofocus
                autocomplete="username"
                placeholder="operador@pirapora.mg.gov.br"
                :class="{ 'has-error': form.errors.email }"
            />
        </div>

        <!-- Campo Senha -->
        <div class="field">
            <label for="password">Senha</label>
            <div class="ctl">
                <input
                    id="password"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    autocomplete="current-password"
                    placeholder="Sua senha de acesso"
                    class="has-btn"
                    :class="{ 'has-error': form.errors.password }"
                />
                <button
                    type="button"
                    class="eye"
                    :aria-pressed="showPassword"
                    @click="showPassword = !showPassword"
                >
                    {{ showPassword ? 'Ocultar' : 'Mostrar' }}
                </button>
            </div>
        </div>

        <!-- Linha: Lembrar-me e Esqueci a Senha -->
        <div class="row">
            <label>
                <input v-model="form.remember" type="checkbox" name="remember" />
                <span>Manter conectado</span>
            </label>

            <Link v-if="canResetPassword" :href="route('password.request')">
                Esqueci a senha
            </Link>
        </div>

        <!-- Mensagens de Alerta ou Erro -->
        <p
            v-if="form.errors.email || form.errors.password || flashError || status || flashSuccess"
            class="msg"
            :class="{ ok: status || flashSuccess }"
            role="alert"
        >
            {{ form.errors.email || form.errors.password || flashError || status || flashSuccess }}
        </p>
        <p v-else class="msg" aria-hidden="true"></p>

        <!-- Botão Entrar -->
        <button class="btn" type="submit" :disabled="form.processing">
            {{ form.processing ? 'Entrando…' : 'Entrar' }}
        </button>

        <!-- Aviso de Acesso e Link Família -->
        <div class="help-box">
            <div class="help-text">
                <ShieldAlert class="help-icon" />
                <span>Acesso restrito a servidores municipais e operadores convidados.</span>
            </div>

            <div class="family-link">
                <Link :href="route('rematricula.index')">
                    <span>É pai ou responsável por estudante? Portal de Rematrícula</span>
                    <ArrowRight class="arrow-icon" />
                </Link>
            </div>
        </div>
    </RotaAuthSceneLayout>
</template>
