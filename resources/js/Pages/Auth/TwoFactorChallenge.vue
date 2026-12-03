<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Lock, Mail, RefreshCw, ShieldCheck } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';
import RotaAuthSceneLayout from './Partials/RotaAuthSceneLayout.vue';

withDefaults(
    defineProps<{
        email_masked: string;
        user_name: string;
        trusted_device_days?: number;
        status?: string;
    }>(),
    {
        trusted_device_days: 30,
    }
);

const form = useForm({
    code: '',
    trust_device: false,
});

const isFastBus = ref(false);
const resendLoading = ref(false);
const resendCountdown = ref(60);
let timer: ReturnType<typeof setInterval> | null = null;

const startCountdown = (seconds = 60) => {
    resendCountdown.value = seconds;
    if (timer) clearInterval(timer);
    timer = setInterval(() => {
        if (resendCountdown.value > 0) {
            resendCountdown.value--;
        } else if (timer) {
            clearInterval(timer);
        }
    }, 1000);
};

onMounted(() => {
    startCountdown(60);
});

onUnmounted(() => {
    if (timer) clearInterval(timer);
});

const handleCodeInput = (e: Event) => {
    const input = e.target as HTMLInputElement;
    const clean = input.value.replace(/\D/g, '').slice(0, 6);
    form.code = clean;
};

const submit = () => {
    if (form.code.length >= 6 && !form.processing) {
        isFastBus.value = true;
        form.post(route('two-factor.store'), {
            onFinish: () => {
                form.reset('code');
                setTimeout(() => {
                    isFastBus.value = false;
                }, 4000);
            },
            onError: () => {
                isFastBus.value = false;
            },
        });
    }
};

const handleResend = () => {
    if (resendCountdown.value > 0 || resendLoading.value) return;

    resendLoading.value = true;
    router.post(
        route('two-factor.resend'),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                resendLoading.value = false;
                startCountdown(60);
            },
        }
    );
};
</script>

<template>
    <Head title="Verificação em Dois Fatores (2FA) — GTEM" />

    <RotaAuthSceneLayout :fast-bus="isFastBus" @submit="submit">
        <h1>Verificação em 2 fatores</h1>
        <p class="sub">Confirme o código temporário enviado ao seu e-mail.</p>

        <!-- Caixa de Destinatário integrada aos Design Tokens -->
        <div class="recipient-box">
            <Mail class="recipient-icon" />
            <div class="recipient-body">
                <span>
                    Olá, <strong>{{ user_name }}</strong>. Enviamos um código de 6 dígitos para:
                </span>
                <code class="recipient-email">{{ email_masked }}</code>
            </div>
        </div>

        <!-- Campo do Código OTP -->
        <div class="field">
            <label for="code" class="otp-label">
                <span>Código de segurança (6 dígitos)</span>
                <small class="otp-validity">Válido por 10 min</small>
            </label>
            <input
                id="code"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                autofocus
                :value="form.code"
                placeholder="000000"
                class="otp-input"
                :class="{ 'has-error': form.errors.code }"
                @input="handleCodeInput"
            />
        </div>

        <!-- Opção de Dispositivo Confiável -->
        <div v-if="trusted_device_days > 0" class="row trust-device-row">
            <label>
                <input
                    v-model="form.trust_device"
                    type="checkbox"
                    name="trust_device"
                />
                <span>Confiar neste dispositivo por {{ trusted_device_days }} dias</span>
            </label>
        </div>

        <!-- Mensagens de Status ou Erro -->
        <p
            v-if="form.errors.code || status"
            class="msg"
            :class="{ ok: status && !form.errors.code }"
            role="alert"
        >
            {{ form.errors.code || status }}
        </p>
        <p v-else class="msg" aria-hidden="true"></p>

        <!-- Botão Principal Amarelo Institucional -->
        <button
            class="btn"
            type="submit"
            :disabled="form.processing || form.code.length < 6"
        >
            <ShieldCheck class="btn-icon" />
            <span>{{ form.processing ? 'Verificando…' : 'Confirmar acesso seguro' }}</span>
        </button>

        <!-- Linha de Reenvio e Retorno -->
        <div class="row otp-actions">
            <button
                type="button"
                class="resend-btn"
                :disabled="resendCountdown > 0 || resendLoading"
                @click="handleResend"
            >
                <RefreshCw class="act-icon" :class="{ spin: resendLoading }" />
                <span>
                    {{ resendCountdown > 0 ? `Reenviar em ${resendCountdown}s` : 'Reenviar código' }}
                </span>
            </button>

            <Link :href="route('login')" class="back-link">
                <ArrowLeft class="act-icon" />
                <span>Voltar ao login</span>
            </Link>
        </div>

        <!-- Rodapé de Segurança -->
        <div class="help-box">
            <div class="help-text">
                <Lock class="help-icon" />
                <span>Ambiente protegido por autenticação em dois fatores (2FA / SEMED).</span>
            </div>
        </div>
    </RotaAuthSceneLayout>
</template>

<style scoped>
.recipient-box {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    padding: 10px 12px;
    margin-bottom: 12px;
    border-radius: 11px;
    background: var(--seg);
    border: 1px solid var(--bd);
    font-size: 0.8rem;
    line-height: 1.35;
}

.recipient-icon {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
    margin-top: 2px;
    color: var(--focus);
}

.recipient-body {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}

.recipient-email {
    align-self: flex-start;
    font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
    font-size: 0.77rem;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 6px;
    background: var(--field);
    border: 1px solid var(--bd);
    color: var(--ink);
}

.otp-label {
    display: flex !important;
    align-items: baseline;
    justify-content: space-between;
}

.otp-validity {
    font-size: 0.74rem;
    font-weight: 600;
    color: var(--muted);
}

.otp-input {
    height: 48px !important;
    text-align: center;
    font-family: ui-monospace, SFMono-Regular, Consolas, monospace !important;
    font-size: 1.4rem !important;
    font-weight: 800 !important;
    letter-spacing: 0.42em;
    padding-left: 0.42em !important;
}

.btn-icon {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
}

.trust-device-row {
    margin-top: 6px !important;
    margin-bottom: 4px !important;
}

.otp-actions {
    margin-top: 10px !important;
    margin-bottom: 2px !important;
}

.resend-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border: 0;
    padding: 0;
    background: transparent;
    color: var(--ink);
    font: 700 0.82rem 'Nunito Sans', sans-serif;
    cursor: pointer;
    transition: opacity 0.2s;
}

.resend-btn:hover:not([disabled]) {
    text-decoration: underline;
}

.resend-btn[disabled] {
    color: var(--muted);
    opacity: 0.7;
    cursor: not-allowed;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.act-icon {
    width: 13px;
    height: 13px;
}

.spin {
    animation: spin360 1s linear infinite;
}

@keyframes spin360 {
    to {
        transform: rotate(360deg);
    }
}
</style>
