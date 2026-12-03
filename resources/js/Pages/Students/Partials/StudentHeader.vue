<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import { usePage } from '@inertiajs/vue3';
import { GraduationCap, UserPlus } from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits<{
    (e: 'open-create'): void;
}>();

const page = usePage<any>();
const canManageStudents = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <GraduationCap class="h-6 w-6" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ canManageStudents ? 'Estudantes & Matrículas de Transporte' : 'Meus Passageiros da Rota' }}
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{
                    canManageStudents
                        ? 'Cadastro de alunos da rede municipal e estadual, alocação de rotas, acompanhamento de frequência e emissão de termos.'
                        : 'Relação operacional de embarque, escola de destino, turno e contato de emergência dos alunos vinculados às suas rotas.'
                }}
            </p>
        </div>

        <div v-if="canManageStudents" class="flex items-center gap-3">
            <BaseButton
                variant="primary"
                @click="$emit('open-create')"
            >
                <UserPlus class="mr-2 h-4 w-4" />
                Nova Matrícula
            </BaseButton>
        </div>
    </div>
</template>
