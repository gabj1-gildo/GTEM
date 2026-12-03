<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { MonitorItem } from '@/types/driver';
import { useForm } from '@inertiajs/vue3';
import { UserCheck } from 'lucide-vue-next';
import { computed, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    monitor?: MonitorItem | null;
    options?: any;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const form = useForm({
    nome: '',
    cpf: '',
    matricula_funcional: '',
    telefone: '',
    status: 'ATIVO',
    user_id: '' as string | number,
});

const statusOptions = [
    { value: 'ATIVO', label: 'Ativo (Apto para Escala)' },
    { value: 'FERIAS', label: 'Em Férias' },
    { value: 'AFASTADO', label: 'Afastado / Licença' },
    { value: 'INATIVO', label: 'Inativo' },
];

const usuariosMonitoresOptions = computed(() => {
    const list = props.options?.usuarios_monitores || [];
    return [
        { value: '', label: 'Nenhum usuário vinculado' },
        ...list.map((u: any) => ({
            value: u.id,
            label: `${u.name} (${u.email})`,
        })),
    ];
});

watch(
    () => props.monitor,
    (mon) => {
        if (mon) {
            form.nome = mon.nome;
            form.cpf = mon.cpf ?? '';
            form.matricula_funcional = mon.matricula_funcional ?? '';
            form.telefone = mon.telefone ?? '';
            form.status = mon.status || 'ATIVO';
            form.user_id = (mon as any)?.user?.id || '';
        } else {
            form.reset();
            form.status = 'ATIVO';
            form.user_id = '';
        }
    },
    { immediate: true }
);

const submit = () => {
    if (props.monitor) {
        form.put(route('monitores.update', props.monitor.id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    } else {
        form.post(route('monitores.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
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
        @close="$emit('close')"
    >
        <template #title>
            <div class="flex items-center gap-2">
                <UserCheck class="h-5 w-5 text-emerald-600" />
                <span>{{ monitor ? 'Editar Monitor Escolar' : 'Novo Monitor Escolar' }}</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-4">
            <BaseInput
                v-model="form.nome"
                label="Nome Completo *"
                placeholder="Ex: MARIA DE LOURDES SANTOS"
                :error="form.errors.nome"
                required
            />

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <BaseInput
                    v-model="form.cpf"
                    label="CPF"
                    placeholder="000.000.000-00"
                    :error="form.errors.cpf"
                />

                <BaseInput
                    v-model="form.matricula_funcional"
                    label="Matrícula Funcional"
                    placeholder="Ex: MON-2026"
                    :error="form.errors.matricula_funcional"
                />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <BaseInput
                    v-model="form.telefone"
                    label="Telefone / WhatsApp"
                    placeholder="(38) 99999-9999"
                    :error="form.errors.telefone"
                />

                <BaseSelect
                    v-model="form.status"
                    label="Situação Funcional *"
                    :options="statusOptions"
                    :error="form.errors.status"
                    required
                />
            </div>

            <div class="rounded-md border border-indigo-200 bg-indigo-50/70 p-3 dark:border-indigo-900/60 dark:bg-indigo-950/30">
                <BaseSelect
                    v-model="form.user_id"
                    label="Vincular a Usuário do Sistema (Acesso Web/App)"
                    :options="usuariosMonitoresOptions"
                    :error="form.errors.user_id"
                    hint="Permite que este monitor acesse o GTEM com seu login institucional para realizar chamadas."
                />
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100 dark:border-slate-800">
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
                >
                    {{ monitor ? 'Salvar Alterações' : 'Cadastrar Monitor' }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
