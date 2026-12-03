<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user as any);

const form = useForm({
    name: user.value?.name || '',
    email: user.value?.email || '',
});

watch(
    user,
    (newUser) => {
        if (newUser) {
            form.name = newUser.name;
            form.email = newUser.email;
        }
    },
    { deep: true }
);

const submitProfile = () => {
    form.patch(route('profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">
                Informações Pessoais
            </h2>

            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Atualize o nome e o endereço de e-mail associados à sua conta de operador.
            </p>
        </header>

        <form
            @submit.prevent="submitProfile"
            class="mt-5 space-y-4 max-w-xl"
        >
            <BaseInput
                id="name"
                v-model="form.name"
                label="Nome Completo *"
                placeholder="Seu nome"
                :error="form.errors.name"
                required
            />

            <BaseInput
                id="email"
                v-model="form.email"
                type="email"
                label="E-mail Institucional *"
                placeholder="seu.email@pirapora.mg.gov.br"
                :error="form.errors.email"
                required
            />

            <div v-if="mustVerifyEmail && user?.email_verified_at === null">
                <p class="mt-2 text-xs text-slate-800 dark:text-slate-200">
                    Seu endereço de e-mail ainda não foi verificado.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded text-xs text-blue-600 underline hover:text-blue-800 focus:outline-none"
                    >
                        Clique aqui para reenviar o e-mail de confirmação.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                >
                    Um novo link de verificação foi enviado para o seu e-mail institucional.
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <BaseButton
                    type="submit"
                    variant="primary"
                    :loading="form.processing"
                    :disabled="form.processing"
                >
                    Salvar Alterações
                </BaseButton>

                <Transition
                    enter-active-class="transition ease-in-out duration-300"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out duration-300"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-xs font-medium text-emerald-600 dark:text-emerald-400"
                    >
                        Alterações salvas com sucesso!
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
