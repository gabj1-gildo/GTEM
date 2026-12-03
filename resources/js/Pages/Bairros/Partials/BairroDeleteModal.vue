<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import type { BairroItem } from '@/types/bairro';
import { router } from '@inertiajs/vue3';
import { AlertTriangle, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    show: boolean;
    bairro: BairroItem | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'deleted'): void;
}>();

const deleting = ref(false);

const confirmDelete = () => {
    if (!props.bairro) return;

    deleting.value = true;
    router.delete(route('bairros.destroy', props.bairro.id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('deleted');
            emit('close');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <BaseModal
        :show="show"
        max-width="md"
        @close="$emit('close')"
    >
        <template #title>
            <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400">
                <span class="inline-flex rounded-lg bg-rose-50 p-2 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                    <Trash2 class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">
                        Excluir Comunidade / Bairro
                    </h3>
                    <p class="text-xs text-slate-500">
                        Confirmação de exclusão do zoneamento municipal
                    </p>
                </div>
            </div>
        </template>

        <div v-if="bairro" class="space-y-4">
            <p class="text-sm text-slate-700 dark:text-slate-300">
                Tem certeza que deseja excluir permanentemente a localidade <strong>{{ bairro.nome }}</strong> ({{ bairro.zona === 'RURAL' ? 'Zona Rural' : 'Zona Urbana' }})?
            </p>

            <div
                v-if="bairro.linhas && bairro.linhas.length > 0"
                class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300"
            >
                <div class="flex items-start gap-2">
                    <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400 mt-0.5" />
                    <div>
                        <strong class="font-bold">Aviso de Vínculo com Rotas:</strong>
                        <p class="mt-0.5">
                            Esta localidade está vinculada a {{ bairro.linhas.length }} rota(s) de transporte. O sistema impedirá a exclusão se ela estiver atrelada a itinerários ativos.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <BaseButton
                    type="button"
                    variant="outline"
                    @click="$emit('close')"
                >
                    Cancelar
                </BaseButton>

                <BaseButton
                    type="button"
                    variant="danger"
                    :loading="deleting"
                    @click="confirmDelete"
                >
                    <Trash2 class="mr-1.5 h-4 w-4" />
                    Excluir Localidade
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
