<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseInput from '@/Components/BaseInput.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseSelect from '@/Components/BaseSelect.vue';
import type { BairroOption, EscolaOption, LinhaOption, Student } from '@/types/student';
import { fetchViaCep, isValidCpf, maskCep, maskCpf, maskPhone } from '@/Utils/cpf';
import { useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Check,
    CheckCircle2,
    GraduationCap,
    HeartHandshake,
    Home,
    Loader2,
    MapPin,
    Phone,
    Search,
    User,
    Users,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    show: boolean;
    student: Student | null;
    linhas: LinhaOption[];
    escolas: EscolaOption[];
    bairros?: BairroOption[];
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved'): void;
    (e: 'inactivate', student: Student): void;
}>();

const page = usePage();
const anoLetivoSelecionado = computed(() => (page.props as any).ano_letivo?.selecionado ?? 2026);
const isEditing = computed(() => !!props.student);

const isSearchingCep = ref(false);
const cepFeedback = ref<string | null>(null);
const initialSnapshot = ref<string>('');

const form = useForm({
    // Ano Letivo
    ano_letivo: (page.props as any).ano_letivo?.selecionado ?? 2026,

    // 1. Dados Pessoais do Aluno
    nome: '',
    cpf: '',
    data_nascimento: '',
    sexo: 'MASCULINO' as 'MASCULINO' | 'FEMININO' | 'OUTRO' | 'NAO_INFORMADO',
    cor_raca: 'PARDA',
    matricula_escolar: '',
    necessidades_especiais: false,
    detalhes_medicos: '',
    status: 'ATIVO',

    // 2. Filiação e Responsável Legal
    nome_mae: '',
    nome_pai: '',
    parentesco_responsavel: 'MAE' as 'MAE' | 'PAI' | 'PADRASTO' | 'MADRASTA' | 'AVO' | 'IRMAO' | 'OUTRO',
    responsavel_nome: '',
    responsavel_cpf: '',
    responsavel_telefone: '',

    // 3. Contato e Endereço Completo com CEP
    telefone_contato: '',
    telefone_contato_2: '',
    cep: '',
    endereco: '',
    numero: '',
    complemento: '',
    bairro: '',
    cidade: 'Pirapora',
    zona: 'RURAL' as 'RURAL' | 'URBANA',

    // 4. Transporte Escolar
    escola_id: '',
    linha_id: '',
    turno: 'MANHA',
    serie: '',
    ponto_embarque: '',
});

// Mapa de escolas para consulta rápida de séries e turnos
const escolaMap = computed(() => {
    const map = new Map<number, EscolaOption>();
    props.escolas.forEach((e) => map.set(e.id, e));
    return map;
});

// Turnos disponíveis filtrados para a escola selecionada
const turnosDisponiveis = computed(() => {
    if (!form.escola_id) {
        return [
            { label: 'Manhã', value: 'MANHA' },
            { label: 'Tarde', value: 'TARDE' },
            { label: 'Noite', value: 'NOITE' },
            { label: 'Integral', value: 'INTEGRAL' },
        ];
    }
    const escola = escolaMap.value.get(Number(form.escola_id));
    if (!escola || !escola.turnos_disponiveis || escola.turnos_disponiveis.length === 0) {
        return [
            { label: 'Manhã', value: 'MANHA' },
            { label: 'Tarde', value: 'TARDE' },
            { label: 'Noite', value: 'NOITE' },
            { label: 'Integral', value: 'INTEGRAL' },
        ];
    }
    const labelMap: Record<string, string> = {
        MANHA: 'Manhã',
        TARDE: 'Tarde',
        INTEGRAL: 'Integral',
        NOITE: 'Noite',
    };
    return escola.turnos_disponiveis.map((t) => ({
        label: labelMap[t] || t,
        value: t,
    }));
});

// Séries disponíveis filtradas para a escola selecionada
const seriesDisponiveis = computed(() => {
    if (!form.escola_id) return [];
    const escola = escolaMap.value.get(Number(form.escola_id));
    if (!escola || !escola.series_disponiveis || escola.series_disponiveis.length === 0) {
        return [];
    }
    return escola.series_disponiveis.map((s) => ({
        label: s,
        value: s,
    }));
});

// Quando muda o responsável (Mãe/Pai/Outro), sincroniza o nome automaticamente
watch(
    () => form.parentesco_responsavel,
    (parentesco) => {
        if (parentesco === 'MAE') {
            if (form.nome_mae) form.responsavel_nome = form.nome_mae;
        } else if (parentesco === 'PAI') {
            if (form.nome_pai) form.responsavel_nome = form.nome_pai;
        }
    }
);

watch(
    () => form.nome_mae,
    (mae) => {
        if (form.parentesco_responsavel === 'MAE') {
            form.responsavel_nome = mae;
        }
    }
);

watch(
    () => form.nome_pai,
    (pai) => {
        if (form.parentesco_responsavel === 'PAI') {
            form.responsavel_nome = pai;
        }
    }
);

// Busca automática de endereço pelo CEP (ViaCEP)
const handleCepChange = async () => {
    const rawDigits = form.cep.replace(/\D/g, '');
    form.cep = maskCep(form.cep);

    if (rawDigits.length === 8) {
        isSearchingCep.value = true;
        cepFeedback.value = 'Consultando CEP...';
        const result = await fetchViaCep(rawDigits);
        isSearchingCep.value = false;

        if (result) {
            cepFeedback.value = 'Endereço localizado com sucesso!';
            if (result.logradouro) form.endereco = result.logradouro;
            if (result.bairro) form.bairro = result.bairro.toUpperCase();
            if (result.localidade) form.cidade = result.localidade;
            setTimeout(() => {
                cepFeedback.value = null;
            }, 3000);
        } else {
            cepFeedback.value = 'CEP não encontrado. Preencha o endereço manualmente.';
            setTimeout(() => {
                cepFeedback.value = null;
            }, 4000);
        }
    }
};

const handleAlunoCpfChange = () => {
    form.cpf = maskCpf(form.cpf);
    if (form.errors.cpf) {
        form.clearErrors('cpf');
    }
};

const handleResponsavelCpfChange = () => {
    form.responsavel_cpf = maskCpf(form.responsavel_cpf);
};

const handlePhone1Change = () => {
    form.telefone_contato = maskPhone(form.telefone_contato);
};

const handlePhone2Change = () => {
    form.telefone_contato_2 = maskPhone(form.telefone_contato_2);
};

// Validação de CPF
const isAlunoCpfValid = computed(() => {
    if (!form.cpf) return true;
    if (isEditing.value && props.student?.cpf && form.cpf.replace(/\D/g, '') === props.student.cpf.replace(/\D/g, '')) {
        return true;
    }
    return isValidCpf(form.cpf);
});

const isResponsavelCpfValid = computed(() => {
    if (!form.responsavel_cpf) return false;
    if (isEditing.value && props.student?.responsavel?.cpf && form.responsavel_cpf.replace(/\D/g, '') === props.student.responsavel.cpf.replace(/\D/g, '')) {
        return true;
    }
    return isValidCpf(form.responsavel_cpf);
});

// Verificação de todos os campos obrigatórios preenchidos
const isFormComplete = computed(() => {
    // Aluno
    const hasNome = form.nome.trim().length >= 3;
    const hasNasc = !!form.data_nascimento;
    const hasSexo = !!form.sexo;
    const hasCor = !!form.cor_raca;
    const cpfAlunoOk = isAlunoCpfValid.value;

    // Responsável
    const hasRespNome = form.responsavel_nome.trim().length >= 3;
    const hasRespCpf = isResponsavelCpfValid.value || form.responsavel_cpf.replace(/\D/g, '').length === 11;
    const hasParentesco = !!form.parentesco_responsavel;

    // Contato e Endereço
    const hasPhone = form.telefone_contato.replace(/\D/g, '').length >= 10;
    const hasEndereco = form.endereco.trim().length >= 3;
    const hasBairro = form.bairro.trim().length >= 2;
    const hasCidade = form.cidade.trim().length >= 2;

    // Matrícula Transporte
    const hasEscola = !!form.escola_id;
    const hasLinha = !!form.linha_id;
    const hasTurno = !!form.turno;
    const hasSerie = form.serie.trim().length >= 1;

    return (
        hasNome &&
        hasNasc &&
        hasSexo &&
        hasCor &&
        cpfAlunoOk &&
        hasRespNome &&
        hasRespCpf &&
        hasParentesco &&
        hasPhone &&
        hasEndereco &&
        hasBairro &&
        hasCidade &&
        hasEscola &&
        hasLinha &&
        hasTurno &&
        hasSerie
    );
});

// Verificação de alterações no formulário (para edição)
const isDirty = computed(() => {
    if (!isEditing.value) return true;
    return JSON.stringify(form.data()) !== initialSnapshot.value;
});

// O botão Salvar só habilita se estiver completo E se tiver alterações (no caso de edição)
const canSubmit = computed(() => {
    if (form.processing) return false;
    if (isEditing.value) {
        return isFormComplete.value && isDirty.value;
    }
    return isFormComplete.value;
});

watch(
    () => props.student,
    (s) => {
        if (s) {
            form.ano_letivo = s.matricula_ativa?.ano_letivo || anoLetivoSelecionado.value;
            form.nome = s.nome;
            form.cpf = s.cpf ? maskCpf(s.cpf) : '';
            form.data_nascimento = s.data_nascimento ? s.data_nascimento.substring(0, 10) : '';
            form.sexo = (s.sexo as any) || 'MASCULINO';
            form.cor_raca = s.cor_raca || 'PARDA';
            form.matricula_escolar = s.matricula_escolar || '';
            form.nome_mae = s.nome_mae || '';
            form.nome_pai = s.nome_pai || '';
            form.parentesco_responsavel = (s.parentesco_responsavel as any) || 'MAE';

            form.responsavel_nome = s.responsavel?.nome || s.nome_mae || '';
            form.responsavel_cpf = s.responsavel?.cpf ? maskCpf(s.responsavel.cpf) : '';
            form.responsavel_telefone = s.responsavel?.telefone_principal ? maskPhone(s.responsavel.telefone_principal) : '';

            form.telefone_contato = s.telefone_contato ? maskPhone(s.telefone_contato) : (s.responsavel?.telefone_principal ? maskPhone(s.responsavel.telefone_principal) : '');
            form.telefone_contato_2 = s.telefone_contato_2 ? maskPhone(s.telefone_contato_2) : '';
            form.cep = s.cep ? maskCep(s.cep) : '';
            form.endereco = s.endereco || s.responsavel?.endereco_residencial || '';
            form.numero = s.numero || '';
            form.complemento = s.complemento || '';
            form.bairro = s.bairro || s.responsavel?.bairro_comunidade || '';
            form.cidade = s.cidade || 'Pirapora';
            form.zona = s.responsavel?.zona || 'RURAL';

            form.necessidades_especiais = s.necessidades_especiais;
            form.detalhes_medicos = s.detalhes_medicos || '';
            form.status = s.status;

            form.linha_id = s.matricula_ativa ? String(s.matricula_ativa.linha_id) : '';
            form.escola_id = s.matricula_ativa ? String(s.matricula_ativa.escola_id) : '';
            form.turno = s.matricula_ativa ? s.matricula_ativa.turno : 'MANHA';
            form.serie = s.matricula_ativa?.serie || '';
            form.ponto_embarque = s.matricula_ativa?.ponto_embarque || '';

            initialSnapshot.value = JSON.stringify(form.data());
        } else {
            form.reset();
            form.ano_letivo = anoLetivoSelecionado.value;
            form.sexo = 'MASCULINO';
            form.cor_raca = 'PARDA';
            form.parentesco_responsavel = 'MAE';
            form.cidade = 'Pirapora';
            form.zona = 'RURAL';
            form.turno = 'MANHA';
            form.status = 'ATIVO';
            form.clearErrors();
            initialSnapshot.value = JSON.stringify(form.data());
        }
    },
    { immediate: true }
);

const onEscolaChange = (novaEscolaId: number) => {
    form.escola_id = String(novaEscolaId);
    const turnos = turnosDisponiveis.value;
    if (!turnos.some((t) => t.value === form.turno)) {
        form.turno = (turnos[0]?.value as any) || 'MANHA';
    }
    const series = seriesDisponiveis.value;
    if (series.length > 0 && !series.some((s) => s.value === form.serie)) {
        form.serie = series[0]?.value || '';
    }
};

const submit = () => {
    if (!canSubmit.value) return;

    if (isEditing.value && props.student) {
        form.put(route('alunos.update', props.student.id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    } else {
        form.post(route('alunos.store'), {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                emit('close');
            },
        });
    }
};

const linhaSelectOptions = computed(() => [
    { label: 'Selecione uma Linha de Transporte...', value: '' },
    ...props.linhas.map((l) => {
        let lotacaoTag = '';
        if (l.is_lotada) {
            lotacaoTag = ` ⚠️ [LOTADA: ${l.alunos_matriculados}/${l.capacidade}]`;
        } else if (typeof l.vagas_restantes === 'number') {
            lotacaoTag = ` (${l.vagas_restantes} vagas livres)`;
        }
        return {
            label: `${l.nome} (${l.tipo_itinerario})${lotacaoTag}`,
            value: String(l.id),
        };
    }),
]);

const selectedLinha = computed(() => {
    if (!form.linha_id) return null;
    return props.linhas.find((l) => String(l.id) === String(form.linha_id)) || null;
});

const escolaSelectOptions = computed(() => [
    { label: 'Selecione a Escola de Destino...', value: '' },
    ...props.escolas.map((e) => ({ label: `${e.nome} (${e.rede})`, value: String(e.id) })),
]);
</script>

<template>
    <BaseModal
        :show="show"
        :title="isEditing ? `Editar Aluno: ${student?.nome}` : 'Cadastro Completo de Aluno e Vaga de Transporte'"
        max-width="3xl"
        @close="$emit('close')"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <!-- 1. DADOS PESSOAIS DO ESTUDANTE -->
            <div class="rounded-md border border-slate-200/80 bg-slate-50/40 p-3.5 dark:border-slate-800 dark:bg-slate-900/40">
                <div class="mb-3 flex items-center justify-between border-b border-slate-200/60 pb-2 dark:border-slate-800">
                    <span class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#0F2942] dark:text-blue-400">
                        <User class="h-4 w-4" />
                        1. Dados Pessoais do Aluno
                    </span>
                    <span class="text-[11px] text-slate-400">
                        Ano Letivo: <strong>{{ form.ano_letivo }}</strong>
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <BaseInput
                            v-model="form.nome"
                            label="Nome Completo do Aluno *"
                            placeholder="Nome civil completo"
                            required
                            :error="form.errors.nome"
                        />
                    </div>

                    <div>
                        <BaseInput
                            v-model="form.data_nascimento"
                            type="date"
                            label="Data de Nascimento *"
                            required
                            :error="form.errors.data_nascimento"
                        />
                    </div>

                    <div>
                        <BaseInput
                            v-model="form.cpf"
                            label="CPF do Aluno"
                            placeholder="000.000.000-00"
                            maxlength="14"
                            :error="form.errors.cpf || (!isAlunoCpfValid ? 'CPF inválido' : undefined)"
                            @input="handleAlunoCpfChange"
                        />
                    </div>

                    <div>
                        <BaseSelect
                            v-model="form.sexo"
                            label="Sexo *"
                            :options="[
                                { label: 'Masculino', value: 'MASCULINO' },
                                { label: 'Feminino', value: 'FEMININO' },
                                { label: 'Outro', value: 'OUTRO' },
                                { label: 'Não Informado', value: 'NAO_INFORMADO' },
                            ]"
                            :error="form.errors.sexo"
                        />
                    </div>

                    <div>
                        <BaseSelect
                            v-model="form.cor_raca"
                            label="Cor / Raça *"
                            :options="[
                                { label: 'Parda', value: 'PARDA' },
                                { label: 'Branca', value: 'BRANCA' },
                                { label: 'Preta', value: 'PRETA' },
                                { label: 'Amarela', value: 'AMARELA' },
                                { label: 'Indígena', value: 'INDIGENA' },
                                { label: 'Não Declarada', value: 'NAO_DECLARADA' },
                            ]"
                            :error="form.errors.cor_raca"
                        />
                    </div>
                </div>
            </div>

            <!-- 2. FILIAÇÃO E DEFINIÇÃO DO RESPONSÁVEL -->
            <div class="rounded-md border border-slate-200/80 bg-slate-50/40 p-3.5 dark:border-slate-800 dark:bg-slate-900/40">
                <div class="mb-3 flex items-center justify-between border-b border-slate-200/60 pb-2 dark:border-slate-800">
                    <span class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#0F2942] dark:text-blue-400">
                        <Users class="h-4 w-4" />
                        2. Filiação e Definição do Responsável
                    </span>
                    <span class="text-[11px] text-slate-400">
                        Responsável receberá o código familiar (RN-09)
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <BaseInput
                        v-model="form.nome_mae"
                        label="Nome Completo da Mãe"
                        placeholder="Nome da genitora"
                        :error="form.errors.nome_mae"
                    />

                    <BaseInput
                        v-model="form.nome_pai"
                        label="Nome Completo do Pai"
                        placeholder="Nome do genitor"
                        :error="form.errors.nome_pai"
                    />
                </div>

                <!-- Definir quem é o Responsável -->
                <div class="mt-3 rounded border border-blue-100 bg-blue-50/50 p-3 dark:border-blue-900/40 dark:bg-blue-950/20">
                    <label class="mb-1.5 block text-xs font-bold text-slate-800 dark:text-slate-200">
                        Definir Responsável Legal pelo Transporte Escolar
                        <span class="text-rose-500 font-bold ml-0.5">*</span>
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="p in [
                                { label: 'Mãe', value: 'MAE' },
                                { label: 'Pai', value: 'PAI' },
                                { label: 'Padrasto', value: 'PADRASTO' },
                                { label: 'Madrasta', value: 'MADRASTA' },
                                { label: 'Avô ou Avó', value: 'AVO' },
                                { label: 'Irmão ou Irmã', value: 'IRMAO' },
                                { label: 'Outro Parente', value: 'OUTRO' },
                            ]"
                            :key="p.value"
                            class="flex items-center gap-2 cursor-pointer rounded border px-3 py-1.5 text-xs font-semibold transition"
                            :class="[
                                form.parentesco_responsavel === p.value
                                    ? 'border-blue-500 bg-white text-blue-900 shadow-2xs dark:bg-slate-800 dark:text-white'
                                    : 'border-slate-200 bg-white/60 text-slate-600 hover:bg-white dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:bg-slate-800'
                            ]"
                        >
                            <input
                                v-model="form.parentesco_responsavel"
                                type="radio"
                                :value="p.value"
                                class="text-blue-600 focus:ring-blue-500"
                            />
                            <span>{{ p.label }}</span>
                        </label>
                    </div>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <BaseInput
                                v-model="form.responsavel_nome"
                                label="Nome do Responsável Legal"
                                placeholder="Nome completo de quem responde pelo aluno"
                                required
                                :error="form.errors.responsavel_nome"
                            />
                        </div>

                        <div>
                            <BaseInput
                                v-model="form.responsavel_cpf"
                                label="CPF do Responsável"
                                placeholder="000.000.000-00"
                                required
                                maxlength="14"
                                :error="form.errors.responsavel_cpf || (form.responsavel_cpf && !isResponsavelCpfValid ? 'CPF inválido' : undefined)"
                                @input="handleResponsavelCpfChange"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. CONTATO E ENDEREÇO COMPLETO COM BUSCA POR CEP -->
            <div class="rounded-md border border-slate-200/80 bg-slate-50/40 p-3.5 dark:border-slate-800 dark:bg-slate-900/40">
                <div class="mb-3 flex items-center justify-between border-b border-slate-200/60 pb-2 dark:border-slate-800">
                    <span class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#0F2942] dark:text-blue-400">
                        <MapPin class="h-4 w-4" />
                        3. Contato e Endereço Residencial (com busca por CEP)
                    </span>
                    <span v-if="cepFeedback" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                        {{ cepFeedback }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <BaseInput
                            v-model="form.telefone_contato"
                            label="Telefone de Contato Principal (WhatsApp) *"
                            placeholder="(38) 99999-0000"
                            required
                            maxlength="15"
                            :error="form.errors.telefone_contato"
                            @input="handlePhone1Change"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <BaseInput
                            v-model="form.telefone_contato_2"
                            label="Telefone 2 / Contato de Emergência"
                            placeholder="(38) 99999-0000"
                            maxlength="15"
                            :error="form.errors.telefone_contato_2"
                            @input="handlePhone2Change"
                        />
                    </div>

                    <!-- CEP com Busca Automática -->
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            CEP (Busca Automática)
                        </label>
                        <div class="relative">
                            <input
                                v-model="form.cep"
                                type="text"
                                placeholder="39270-000"
                                maxlength="9"
                                class="w-full rounded-md border border-slate-300 py-1.5 pl-3 pr-8 text-xs transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                @input="handleCepChange"
                            />
                            <div class="absolute right-2.5 top-2">
                                <Loader2 v-if="isSearchingCep" class="h-4 w-4 animate-spin text-blue-600" />
                                <Search v-else class="h-4 w-4 text-slate-400" />
                            </div>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <BaseInput
                            v-model="form.endereco"
                            label="Endereço / Logradouro *"
                            placeholder="Rua, Avenida, Fazenda ou Povoado"
                            required
                            :error="form.errors.endereco"
                        />
                    </div>

                    <div>
                        <BaseInput
                            v-model="form.numero"
                            label="Número / KM"
                            placeholder="Ex: 120, S/N"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Bairro ou Comunidade Rural
                                <span class="text-rose-500 font-bold ml-0.5">*</span>
                            </label>
                            <input
                                v-model="form.bairro"
                                list="bairros-estudante-list"
                                placeholder="Selecione ou digite o bairro..."
                                class="w-full rounded-md border border-slate-300 px-3 py-1.5 text-xs transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                required
                            />
                            <datalist id="bairros-estudante-list">
                                <option
                                    v-for="b in (bairros || [])"
                                    :key="b.id"
                                    :value="b.nome"
                                >
                                    {{ b.nome }} ({{ b.zona }})
                                </option>
                            </datalist>
                        </div>
                    </div>

                    <div>
                        <BaseInput
                            v-model="form.cidade"
                            label="Cidade"
                            placeholder="Pirapora"
                            required
                            :error="form.errors.cidade"
                        />
                    </div>

                    <div>
                        <BaseInput
                            v-model="form.complemento"
                            label="Complemento"
                            placeholder="Apto, Casa 2, Ref."
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <BaseSelect
                            v-model="form.zona"
                            label="Zona Residencial"
                            required
                            :options="[
                                { label: 'Zona Rural', value: 'RURAL' },
                                { label: 'Zona Urbana', value: 'URBANA' },
                            ]"
                        />
                    </div>
                </div>
            </div>

            <!-- 4. VAGA DE TRANSPORTE ESCOLAR -->
            <div class="rounded-md border border-slate-200/80 bg-slate-50/40 p-3.5 dark:border-slate-800 dark:bg-slate-900/40">
                <div class="mb-3 flex items-center justify-between border-b border-slate-200/60 pb-2 dark:border-slate-800">
                    <span class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#0F2942] dark:text-blue-400">
                        <GraduationCap class="h-4 w-4" />
                        4. Escola, Série, Turno e Linha de Transporte
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <BaseSelect
                            :model-value="form.escola_id"
                            label="Escola de Destino *"
                            :options="escolaSelectOptions"
                            required
                            :error="form.errors.escola_id"
                            @update:model-value="onEscolaChange(Number($event))"
                        />
                    </div>

                    <div>
                        <BaseSelect
                            v-model="form.turno"
                            label="Turno Escolar *"
                            :options="turnosDisponiveis"
                            required
                            :error="form.errors.turno"
                        />
                    </div>

                    <div>
                        <template v-if="seriesDisponiveis.length > 0">
                            <BaseSelect
                                v-model="form.serie"
                                label="Série / Ano Escolar *"
                                :options="seriesDisponiveis"
                                required
                                :error="form.errors.serie"
                            />
                        </template>
                        <template v-else>
                            <BaseInput
                                v-model="form.serie"
                                label="Série / Ano Escolar *"
                                placeholder="Ex: 9º Ano, 1º Médio"
                                required
                                :error="form.errors.serie"
                            />
                        </template>
                    </div>

                    <div class="sm:col-span-2">
                        <BaseSelect
                            v-model="form.linha_id"
                            label="Linha / Rota de Ônibus *"
                            :options="linhaSelectOptions"
                            required
                            :error="form.errors.linha_id"
                        />
                        <div
                            v-if="selectedLinha?.is_lotada && (!isEditing || student?.matricula_ativa?.linha_id !== Number(form.linha_id))"
                            class="mt-2 flex items-center gap-2 rounded-md border border-amber-300 bg-amber-50 p-2.5 text-xs text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-300"
                        >
                            <AlertCircle class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <span>
                                <strong>Lotação Atingida (RN-01):</strong> Esta linha atingiu a capacidade máxima ({{ selectedLinha.capacidade }} alunos). Ao salvar, o estudante será direcionado para a <strong>Fila de Espera oficial</strong> da rota.
                            </span>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <BaseInput
                            v-model="form.ponto_embarque"
                            label="Ponto de Embarque / Referência"
                            placeholder="Porteira da Fazenda, Posto de Saúde, etc."
                            :error="form.errors.ponto_embarque"
                        />
                    </div>
                </div>
            </div>

            <!-- 5. BARRA DE AÇÕES COMPACTA (Sem área ociosa, Cancelar Vermelho, Salvar Verde condicionado) -->
            <div class="sticky bottom-0 -mx-5 -mb-4 mt-3 flex items-center justify-between gap-2 border-t border-slate-200/80 bg-white/95 px-5 py-2.5 backdrop-blur-xs dark:border-slate-800 dark:bg-slate-900/95 z-10">
                <!-- Lado Esquerdo: Botão Inativar (se edição) ou Mensagem de Validação -->
                <div class="flex items-center gap-2">
                    <BaseButton
                        v-if="isEditing && student"
                        variant="outline"
                        type="button"
                        size="sm"
                        class="text-rose-600 hover:bg-rose-50 hover:text-rose-700 border-rose-200 dark:border-rose-900/60 dark:text-rose-400"
                        @click="$emit('inactivate', student)"
                    >
                        Inativar Aluno
                    </BaseButton>

                    <span v-if="form.hasErrors" class="text-[11px] text-rose-600 dark:text-rose-400 flex items-center gap-1 font-semibold">
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        {{ Object.values(form.errors)[0] }}
                    </span>
                    <span v-else-if="!isFormComplete" class="text-[11px] text-amber-700 dark:text-amber-400 flex items-center gap-1 font-medium">
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        Preencha todos os campos obrigatórios para habilitar o salvamento.
                    </span>
                    <span v-else-if="isEditing && !isDirty" class="text-[11px] text-slate-500 dark:text-slate-400 italic">
                        Nenhuma alteração detectada.
                    </span>
                </div>

                <!-- Lado Direito: Cancelar (Vermelho) e Salvar (Verde condicionado) -->
                <div class="flex items-center gap-2">
                    <!-- Botão Cancelar: VERMELHO -->
                    <button
                        type="button"
                        class="inline-flex items-center justify-center font-medium rounded transition-all duration-150 px-3.5 py-1.5 text-xs gap-1.5 border border-rose-300 text-rose-600 hover:bg-rose-50 hover:border-rose-400 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-950/40 shadow-xs"
                        @click="$emit('close')"
                    >
                        Cancelar
                    </button>

                    <!-- Botão Salvar: VERDE, habilitado apenas quando completo e com alterações -->
                    <BaseButton
                        variant="success"
                        type="submit"
                        size="sm"
                        :loading="form.processing"
                        :disabled="!canSubmit"
                        :title="!canSubmit ? 'Preencha todos os campos obrigatórios' : ''"
                    >
                        <Check class="h-3.5 w-3.5 mr-1" />
                        {{ isEditing ? 'Salvar Alterações' : 'Concluir Cadastro' }}
                    </BaseButton>
                </div>
            </div>
        </form>
    </BaseModal>
</template>
