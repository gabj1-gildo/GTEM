<script setup lang="ts">
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { EscolaItem } from '@/types/escola';
import { useForm } from '@inertiajs/vue3';
import { Check, Plus, School, X } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    escola: EscolaItem | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const initialSnapshot = ref<string>('');

const form = useForm({
    nome: '',
    codigo_inep: '',
    rede: 'MUNICIPAL' as 'MUNICIPAL' | 'ESTADUAL' | 'FEDERAL' | 'PRIVADA',
    telefone: '',
    endereco: '',
    turnos_disponiveis: ['MANHA', 'TARDE'] as Array<'MANHA' | 'TARDE' | 'INTEGRAL' | 'NOITE'>,
    series_disponiveis: [] as string[],
    status: 'ATIVA' as 'ATIVA' | 'INATIVA',
});

// Validação de preenchimento dos campos obrigatórios
const isFormComplete = computed(() => {
    return (
        form.nome.trim().length >= 3 &&
        !!form.rede &&
        form.turnos_disponiveis.length > 0 &&
        !!form.status
    );
});

// Verificação de alterações na edição
const isDirty = computed(() => {
    if (!props.escola) return true;
    return JSON.stringify(form.data()) !== initialSnapshot.value;
});

const canSubmit = computed(() => {
    if (form.processing) return false;
    if (props.escola) {
        return isFormComplete.value && isDirty.value;
    }
    return isFormComplete.value;
});

// Grupos de séries predefinidas para facilitar marcação rápida
const seriesOptions = [
    {
        grupo: 'Educação Infantil',
        series: ['Berçário', 'Maternal I', 'Maternal II', '1º Período', '2º Período'],
    },
    {
        grupo: 'Ensino Fundamental I',
        series: ['1º Ano', '2º Ano', '3º Ano', '4º Ano', '5º Ano'],
    },
    {
        grupo: 'Ensino Fundamental II',
        series: ['6º Ano', '7º Ano', '8º Ano', '9º Ano'],
    },
    {
        grupo: 'Ensino Médio & EJA',
        series: ['1º Ano Médio', '2º Ano Médio', '3º Ano Médio', 'EJA Fundamental', 'EJA Médio'],
    },
];

const toggleSerie = (serie: string) => {
    const idx = form.series_disponiveis.indexOf(serie);
    if (idx > -1) {
        form.series_disponiveis.splice(idx, 1);
    } else {
        form.series_disponiveis.push(serie);
    }
};

const selectAllInGroup = (series: string[]) => {
    const allSelected = series.every((s) => form.series_disponiveis.includes(s));
    if (allSelected) {
        form.series_disponiveis = form.series_disponiveis.filter((s) => !series.includes(s));
    } else {
        series.forEach((s) => {
            if (!form.series_disponiveis.includes(s)) form.series_disponiveis.push(s);
        });
    }
};

const toggleTurno = (turno: 'MANHA' | 'TARDE' | 'INTEGRAL' | 'NOITE') => {
    const idx = form.turnos_disponiveis.indexOf(turno);
    if (idx > -1) {
        if (form.turnos_disponiveis.length > 1) {
            form.turnos_disponiveis.splice(idx, 1);
        }
    } else {
        form.turnos_disponiveis.push(turno);
    }
};

watch(
    () => props.escola,
    (val) => {
        if (val) {
            form.nome = val.nome;
            form.codigo_inep = val.codigo_inep || '';
            form.rede = val.rede;
            form.telefone = val.telefone || '';
            form.endereco = val.endereco || '';
            form.turnos_disponiveis = val.turnos_disponiveis && val.turnos_disponiveis.length > 0
                ? [...val.turnos_disponiveis]
                : ['MANHA', 'TARDE'];
            form.series_disponiveis = val.series_disponiveis ? [...val.series_disponiveis] : [];
            form.status = val.status;
        } else {
            form.reset();
            form.turnos_disponiveis = ['MANHA', 'TARDE'];
            form.series_disponiveis = [
                '1º Ano', '2º Ano', '3º Ano', '4º Ano', '5º Ano',
                '6º Ano', '7º Ano', '8º Ano', '9º Ano',
            ];
            form.rede = 'MUNICIPAL';
            form.status = 'ATIVA';
        }
        nextTick(() => {
            initialSnapshot.value = JSON.stringify(form.data());
        });
    },
    { immediate: true }
);

const submit = () => {
    if (!canSubmit.value) return;
    if (props.escola) {
        form.put(route('escolas.update', props.escola.id), {
            onSuccess: () => emit('close'),
        });
    } else {
        form.post(route('escolas.store'), {
            onSuccess: () => emit('close'),
        });
    }
};
</script>

<template>
    <BaseModal
        :show="show"
        :title="escola ? 'Editar Escola / Unidade' : 'Cadastrar Nova Escola'"
        max-width="3xl"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-5">
            <!-- 1. Dados Básicos -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <BaseInput
                        v-model="form.nome"
                        label="Nome da Escola / Unidade *"
                        placeholder="Ex: E.M. Dona Cândida"
                        required
                        :error="form.errors.nome"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.codigo_inep"
                        label="Código INEP"
                        placeholder="Ex: 31089234"
                        :error="form.errors.codigo_inep"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <BaseSelect
                        v-model="form.rede"
                        label="Rede de Ensino *"
                        :options="[
                            { label: 'Municipal (SEMED)', value: 'MUNICIPAL' },
                            { label: 'Estadual (SRE)', value: 'ESTADUAL' },
                            { label: 'Federal (IFNMG)', value: 'FEDERAL' },
                            { label: 'Privada', value: 'PRIVADA' },
                        ]"
                        :error="form.errors.rede"
                    />
                </div>

                <div>
                    <BaseInput
                        v-model="form.telefone"
                        label="Telefone / Contato"
                        placeholder="(38) 3749-0000"
                        :error="form.errors.telefone"
                    />
                </div>

                <div>
                    <BaseSelect
                        v-model="form.status"
                        label="Status da Unidade *"
                        :options="[
                            { label: 'Ativa', value: 'ATIVA' },
                            { label: 'Inativa', value: 'INATIVA' },
                        ]"
                        :error="form.errors.status"
                    />
                </div>
            </div>

            <div>
                <BaseInput
                    v-model="form.endereco"
                    label="Endereço / Localização"
                    placeholder="Rua, número, bairro ou referência..."
                    :error="form.errors.endereco"
                />
            </div>

            <!-- 2. Turnos Disponíveis -->
            <div class="rounded-md border border-slate-200/80 bg-slate-50/50 p-4 dark:border-slate-800 dark:bg-slate-900/40">
                <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                    Turnos Atendidos por esta Escola *
                </label>
                <div class="flex flex-wrap gap-3">
                    <label
                        v-for="turno in (['MANHA', 'TARDE', 'INTEGRAL', 'NOITE'] as const)"
                        :key="turno"
                        class="flex items-center gap-2 cursor-pointer rounded-md border px-3 py-2 text-xs font-semibold transition"
                        :class="[
                            form.turnos_disponiveis.includes(turno)
                                ? 'border-blue-500 bg-blue-50/70 text-blue-900 dark:border-blue-700 dark:bg-blue-950/40 dark:text-blue-300'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400'
                        ]"
                        @click.prevent="toggleTurno(turno)"
                    >
                        <input
                            type="checkbox"
                            :checked="form.turnos_disponiveis.includes(turno)"
                            class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        />
                        <span>{{ turno === 'MANHA' ? 'Manhã' : turno === 'TARDE' ? 'Tarde' : turno === 'INTEGRAL' ? 'Integral' : 'Noite' }}</span>
                    </label>
                </div>
                <span v-if="form.errors.turnos_disponiveis" class="mt-1 block text-xs text-red-500">
                    {{ form.errors.turnos_disponiveis }}
                </span>
            </div>

            <!-- 3. Séries Específicas Atendidas (ex: 9º Ano) -->
            <div class="rounded-md border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">
                            Séries e Anos Escolares Atendidos ({{ form.series_disponiveis.length }} selecionadas)
                        </label>
                        <p class="text-[11px] text-slate-500">
                            Estas opções restringem as séries disponíveis para os pais durante a rematrícula no Portal da Família.
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="grupo in seriesOptions"
                        :key="grupo.grupo"
                        class="rounded border border-slate-100 p-3 dark:border-slate-800"
                    >
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ grupo.grupo }}
                            </span>
                            <button
                                type="button"
                                class="text-[11px] font-semibold text-blue-600 hover:underline dark:text-blue-400"
                                @click="selectAllInGroup(grupo.series)"
                            >
                                {{ grupo.series.every((s) => form.series_disponiveis.includes(s)) ? 'Desmarcar todos' : 'Marcar todos' }}
                            </button>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="serie in grupo.series"
                                :key="serie"
                                type="button"
                                class="rounded px-2.5 py-1 text-xs font-medium transition"
                                :class="[
                                    form.series_disponiveis.includes(serie)
                                        ? 'bg-[#0F2942] text-white shadow-2xs font-semibold'
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'
                                ]"
                                @click="toggleSerie(serie)"
                            >
                                {{ serie }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ações (Sticky Bottom compacto: Cancelar Vermelho, Salvar Verde condicionado) -->
            <div class="sticky bottom-0 -mx-5 -mb-4 mt-3 flex items-center justify-between gap-2 border-t border-slate-200/80 bg-white/95 px-5 py-2.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10">
                <div class="text-[11px] text-slate-500">
                    <span v-if="!isFormComplete" class="text-amber-600 dark:text-amber-400 font-medium">
                        Preencha os campos obrigatórios (*).
                    </span>
                    <span v-else-if="escola && !isDirty" class="italic text-slate-400">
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
                        {{ escola ? 'Salvar Alterações' : 'Cadastrar Escola' }}
                    </BaseButton>
                </div>
            </div>
        </form>
    </BaseModal>
</template>
