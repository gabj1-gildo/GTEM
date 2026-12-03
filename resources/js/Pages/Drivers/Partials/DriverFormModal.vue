<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import { isValidCpf, maskCpf, maskPhone } from '@/Utils/cpf';
import type { Driver } from '@/types/driver';
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    driver: Driver | null;
    options?: any;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
}>();

const isEditing = computed(() => !!props.driver);
const initialSnapshot = ref<string>('');

const form = useForm({
    nome: '',
    cpf: '',
    data_nascimento: '',
    matricula_funcional: '',
    numero_cnh: '',
    categoria_cnh: 'D',
    validade_cnh: '',
    validade_curso_transporte_escolar: '',
    validade_curso_passageiros: '',
    telefone: '',
    status: 'ATIVO',
    user_id: '' as string | number,
});

const usuariosMotoristasOptions = computed(() => {
    const list = props.options?.usuarios_motoristas || [];
    return [
        { value: '', label: 'Nenhum usuário vinculado' },
        ...list.map((u: any) => ({
            value: u.id,
            label: `${u.name} (${u.email})`,
        })),
    ];
});

// Validação de CPF
const isCpfValid = computed(() => {
    if (!form.cpf) return false;
    return isValidCpf(form.cpf);
});

// Validação dos campos obrigatórios
const isFormComplete = computed(() => {
    return (
        form.nome.trim().length >= 3 &&
        isCpfValid.value &&
        !!form.data_nascimento &&
        form.numero_cnh.trim().length >= 5 &&
        !!form.categoria_cnh &&
        !!form.validade_cnh &&
        !!form.status
    );
});

// Verificação de alterações na edição
const isDirty = computed(() => {
    if (!isEditing.value) return true;
    return JSON.stringify(form.data()) !== initialSnapshot.value;
});

const canSubmit = computed(() => {
    if (form.processing) return false;
    if (isEditing.value) {
        return isFormComplete.value && isDirty.value;
    }
    return isFormComplete.value;
});

watch(
    () => props.driver,
    (d) => {
        if (d) {
            form.nome = d.nome;
            form.cpf = d.cpf ? maskCpf(d.cpf) : '';
            form.data_nascimento = d.data_nascimento ? d.data_nascimento.substring(0, 10) : '';
            form.matricula_funcional = d.matricula_funcional || '';
            form.numero_cnh = d.numero_cnh;
            form.categoria_cnh = d.categoria_cnh;
            form.validade_cnh = d.validade_cnh ? d.validade_cnh.substring(0, 10) : '';
            form.validade_curso_transporte_escolar = d.validade_curso_transporte_escolar ? d.validade_curso_transporte_escolar.substring(0, 10) : '';
            form.validade_curso_passageiros = d.validade_curso_passageiros ? d.validade_curso_passageiros.substring(0, 10) : '';
            form.telefone = d.telefone ? maskPhone(d.telefone) : '';
            form.status = d.status;
            form.user_id = (d as any)?.user?.id || '';
        } else {
            form.reset();
            form.categoria_cnh = 'D';
            form.status = 'ATIVO';
            form.user_id = '';
        }
        nextTick(() => {
            initialSnapshot.value = JSON.stringify(form.data());
        });
    },
    { immediate: true }
);

const handleCpfInput = () => {
    form.cpf = maskCpf(form.cpf);
};

const handlePhoneInput = () => {
    form.telefone = maskPhone(form.telefone);
};

const submit = () => {
    if (!canSubmit.value) return;
    if (isEditing.value && props.driver) {
        form.put(route('motoristas.update', props.driver.id), {
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    } else {
        form.post(route('motoristas.store'), {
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
        max-width="2xl"
        @close="$emit('close')"
    >
        <template #title>
            {{ isEditing ? 'Editar Motorista' : 'Cadastrar Novo Motorista' }}
        </template>

        <form @submit.prevent="submit" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <BaseInput
                        v-model="form.nome"
                        label="Nome Completo *"
                        placeholder="Ex: SILVIO CESAR ALVES PEREIRA"
                        :error="form.errors.nome"
                        required
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.cpf"
                        label="CPF *"
                        placeholder="000.000.000-00"
                        :error="form.errors.cpf || (!isCpfValid && form.cpf ? 'CPF inválido (dígitos verificadores)' : undefined)"
                        required
                        @input="handleCpfInput"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.data_nascimento"
                        type="date"
                        label="Data de Nascimento *"
                        :error="form.errors.data_nascimento"
                        required
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.matricula_funcional"
                        label="Matrícula Funcional (SEMED)"
                        placeholder="Ex: 201844"
                        :error="form.errors.matricula_funcional"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.telefone"
                        label="Telefone / WhatsApp"
                        placeholder="(38) 99999-0000"
                        :error="form.errors.telefone"
                        @input="handlePhoneInput"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.numero_cnh"
                        label="Número da CNH *"
                        placeholder="Ex: 01234567890"
                        :error="form.errors.numero_cnh"
                        required
                    />
                </div>

                <div>
                    <BaseSelect
                        v-model="form.categoria_cnh"
                        label="Categoria CNH (CONTRAN) *"
                        :error="form.errors.categoria_cnh"
                        required
                        :options="[
                            { label: 'Categoria D (Transporte Coletivo)', value: 'D' },
                            { label: 'Categoria AD (Moto + Coletivo)', value: 'AD' },
                            { label: 'Categoria AE (Coletivo Articulado)', value: 'AE' },
                        ]"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.validade_cnh"
                        type="date"
                        label="Validade da CNH (RN-05) *"
                        :error="form.errors.validade_cnh"
                        required
                    />
                </div>

                <div>
                    <BaseSelect
                        v-model="form.status"
                        label="Situação Funcional *"
                        :error="form.errors.status"
                        required
                        :options="[
                            { label: 'Ativo', value: 'ATIVO' },
                            { label: 'Férias', value: 'FERIAS' },
                            { label: 'Afastado / Licença', value: 'AFASTADO' },
                            { label: 'Inativo', value: 'INATIVO' },
                        ]"
                    />
                </div>

                <div class="col-span-1 sm:col-span-2 rounded-md border border-blue-200 bg-blue-50/70 p-3 dark:border-blue-900/60 dark:bg-blue-950/30">
                    <BaseSelect
                        v-model="form.user_id"
                        label="Vincular a Usuário do Sistema (Acesso Web/App)"
                        :options="usuariosMotoristasOptions"
                        :error="form.errors.user_id"
                        hint="Permite que este motorista acesse o GTEM com seu login institucional para ver suas escalas."
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.validade_curso_transporte_escolar"
                        type="date"
                        label="Validade Curso Transporte Escolar (DETRAN)"
                        :error="form.errors.validade_curso_transporte_escolar"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.validade_curso_passageiros"
                        type="date"
                        label="Validade Curso Transporte Coletivo Pass."
                        :error="form.errors.validade_curso_passageiros"
                    />
                </div>
            </div>

            <!-- Footer Compacto: Cancelar Vermelho, Salvar Verde condicionado -->
            <div class="sticky bottom-0 -mx-5 -mb-4 mt-3 flex items-center justify-between gap-2 border-t border-slate-200/80 bg-white/95 px-5 py-2.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10">
                <div class="text-[11px] text-slate-500">
                    <span v-if="!isFormComplete" class="text-amber-600 dark:text-amber-400 font-medium">
                        Preencha os campos obrigatórios (*) com CPF válido.
                    </span>
                    <span v-else-if="isEditing && !isDirty" class="italic text-slate-400">
                        Nenhuma alteração detectada.
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <BaseButton
                        type="button"
                        variant="danger-outline"
                        size="sm"
                        @click="$emit('close')"
                    >
                        Cancelar
                    </BaseButton>

                    <BaseButton
                        type="submit"
                        variant="success"
                        size="sm"
                        :loading="form.processing"
                        :disabled="!canSubmit"
                    >
                        {{ isEditing ? 'Salvar Alterações' : 'Cadastrar Motorista' }}
                    </BaseButton>
                </div>
            </div>
        </form>
    </BaseModal>
</template>
