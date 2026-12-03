<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import type { BairroItem } from '@/types/bairro';
import { useForm } from '@inertiajs/vue3';
import { Building2, MapPin, Trees } from 'lucide-vue-next';
import { computed, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    bairro: BairroItem | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const form = useForm({
    nome: '',
    zona: 'RURAL' as 'URBANA' | 'RURAL',
});

const isEditing = computed(() => !!props.bairro);

watch(
    () => [props.show, props.bairro],
    ([open, item]) => {
        if (!open) return;
        if (item) {
            const current = item as BairroItem;
            form.nome = current.nome;
            form.zona = current.zona;
        } else {
            form.nome = '';
            form.zona = 'RURAL';
        }
        form.clearErrors();
    },
    { immediate: true }
);

const submit = () => {
    if (isEditing.value && props.bairro) {
        form.put(route('bairros.update', props.bairro.id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    } else {
        form.post(route('bairros.store'), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    }
};
</script>

<template>
    <BaseModal
        :show="show"
        max-width="md"
        @close="$emit('close')"
    >
        <template #title>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded-lg bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <MapPin class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">
                        {{ isEditing ? 'Editar Comunidade / Bairro' : 'Cadastrar Comunidade Rural ou Bairro' }}
                    </h3>
                    <p class="text-xs text-slate-500">
                        {{ isEditing ? 'Atualize as informações da localidade municipal' : 'Adicione uma nova localidade ao zoneamento escolar de Pirapora' }}
                    </p>
                </div>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Nome -->
            <div>
                <BaseInput
                    v-model="form.nome"
                    label="Nome da Comunidade ou Bairro *"
                    placeholder="Ex: Comunidade Nova Esperança, Bairro Santos Dumont..."
                    :error="form.errors.nome"
                    required
                />
            </div>

            <!-- Zona Territorial -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                    Zona Territorial *
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label
                        class="relative flex cursor-pointer items-center gap-3 rounded-lg border p-3 transition"
                        :class="form.zona === 'RURAL' ? 'border-emerald-500 bg-emerald-50/50 dark:border-emerald-500 dark:bg-emerald-950/30' : 'border-slate-200 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/40'"
                    >
                        <input
                            v-model="form.zona"
                            type="radio"
                            value="RURAL"
                            class="sr-only"
                        />
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                            <Trees class="h-4 w-4" />
                        </div>
                        <div>
                            <span class="block text-xs font-bold text-slate-900 dark:text-slate-100">
                                Zona Rural
                            </span>
                            <span class="block text-[11px] text-slate-500">
                                Comunidades e povoados
                            </span>
                        </div>
                    </label>

                    <label
                        class="relative flex cursor-pointer items-center gap-3 rounded-lg border p-3 transition"
                        :class="form.zona === 'URBANA' ? 'border-sky-500 bg-sky-50/50 dark:border-sky-500 dark:bg-sky-950/30' : 'border-slate-200 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/40'"
                    >
                        <input
                            v-model="form.zona"
                            type="radio"
                            value="URBANA"
                            class="sr-only"
                        />
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                            <Building2 class="h-4 w-4" />
                        </div>
                        <div>
                            <span class="block text-xs font-bold text-slate-900 dark:text-slate-100">
                                Zona Urbana
                            </span>
                            <span class="block text-[11px] text-slate-500">
                                Bairros da sede municipal
                            </span>
                        </div>
                    </label>
                </div>
                <p v-if="form.errors.zona" class="mt-1 text-xs text-rose-600">
                    {{ form.errors.zona }}
                </p>
            </div>

            <!-- Botões de Ação -->
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <BaseButton
                    type="button"
                    variant="outline"
                    @click="$emit('close')"
                >
                    Cancelar
                </BaseButton>

                <BaseButton
                    type="submit"
                    variant="primary"
                    :loading="form.processing"
                    :disabled="!form.nome.trim()"
                >
                    {{ isEditing ? 'Salvar Alterações' : 'Cadastrar Localidade' }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
