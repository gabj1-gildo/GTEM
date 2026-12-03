<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref<HTMLInputElement | null>(null);
const currentPasswordInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">
                Segurança e Senha
            </h2>

            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Certifique-se de que sua conta utilize uma senha segura com pelo menos 8 caracteres para garantir a integridade dos dados municipais.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-5 space-y-4 max-w-xl">
            <BaseInput
                id="current_password"
                ref="currentPasswordInput"
                v-model="form.current_password"
                type="password"
                label="Senha Atual *"
                placeholder="Informe sua senha atual"
                :error="form.errors.current_password"
                required
            />

            <BaseInput
                id="password"
                ref="passwordInput"
                v-model="form.password"
                type="password"
                label="Nova Senha *"
                placeholder="Mínimo 8 caracteres"
                :error="form.errors.password"
                required
            />

            <BaseInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                label="Confirmar Nova Senha *"
                placeholder="Repita a nova senha"
                :error="form.errors.password_confirmation"
                required
            />

            <div class="flex items-center gap-3 pt-2">
                <BaseButton
                    type="submit"
                    variant="primary"
                    :loading="form.processing"
                    :disabled="form.processing"
                >
                    Atualizar Senha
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
                        Senha alterada com sucesso!
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
