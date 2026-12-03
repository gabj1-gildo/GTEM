export type ReportTab = 'sete' | 'atendimento' | 'manutencoes';

export interface SeteKpis {
    total_alunos: number;
    rural_count: number;
    urbana_count: number;
    fundamental_count: number;
    medio_count: number;
    outro_nivel_count: number;
}

export interface SeteRegistro {
    id: number;
    aluno_id: number;
    nome_aluno: string;
    data_nascimento: string;
    sexo: string;
    cor: string;
    nome_responsavel: string;
    grau_parentesco:
        | 'Pai, Mãe, Padrastro, ou Madrasta'
        | 'Avô ou Avó'
        | 'Irmão ou Irmã'
        | 'Outro Parente'
        | string;
    endereco_aluno: string;
    localizacao_aluno: 'Rural' | 'Urbana' | string;
    nivel: 'Fundamental' | 'Médio' | 'Infantil' | 'Outro' | string;
    turno: 'Manhã' | 'Tarde' | 'Noite' | 'Integral' | string;
    escola_nome?: string;
    linha_nome?: string;
}

export interface SeteData {
    ano_letivo: number;
    filters: {
        ano_letivo?: number | string | null;
        escola_id?: number | string | null;
        linha_id?: number | string | null;
        turno?: string | null;
        localizacao?: string | null;
        search?: string | null;
    };
    kpis: SeteKpis;
    registros: SeteRegistro[];
    options: {
        anos_letivos: Array<{
            id: number;
            ano: number;
            nome: string;
            ativo: boolean;
        }>;
        escolas: Array<{
            id: number;
            nome: string;
            rede: string;
        }>;
        linhas: Array<{
            id: number;
            nome: string;
            tipo_itinerario?: string | null;
        }>;
    };
}

export interface FundebKpis {
    total_alunos: number;
    rural_count: number;
    rural_percent: number;
    urbano_count: number;
    municipal_count: number;
    estadual_count: number;
    fundamental_count: number;
    infantil_count: number;
    medio_count: number;
    total_km_diario: number;
    custo_total_acumulado: number;
    custo_per_capita: number;
}

export interface FundebLinha {
    id: number;
    codigo: string;
    nome: string;
    tipo: string;
    veiculo_placa: string;
    km_estimada: number;
    total_alunos: number;
    capacidade: number;
    taxa_ocupacao: number;
}

export interface FundebEscola {
    id: number;
    nome: string;
    rede: string;
    polo_regiao: string;
    total_alunos: number;
}

export interface FundebData {
    ano_letivo: number;
    kpis: FundebKpis;
    linhas: FundebLinha[];
    escolas: FundebEscola[];
}

export interface TceKpis {
    total_investido: number;
    total_pecas: number;
    total_servicos: number;
    total_ordens: number;
    total_preventivas: number;
    total_corretivas: number;
}

export interface TceVeiculoDespesa {
    veiculo_id: number;
    placa: string;
    modelo: string;
    e_contas: string;
    ano: number | string;
    total_ordens: number;
    total_preventivas: number;
    total_corretivas: number;
    valor_pecas: number;
    valor_servicos: number;
    valor_total: number;
}

export interface TceOrdem {
    id: number;
    numero_ordem: string;
    data_servico: string;
    placa: string;
    fornecedor: string;
    servico: string;
    tipo: string;
    valor_total: number;
}

export interface TceData {
    filters: {
        data_inicio?: string | null;
        data_fim?: string | null;
        veiculo_id?: string | number | null;
    };
    kpis: TceKpis;
    por_veiculo: TceVeiculoDespesa[];
    ordens_recentes: TceOrdem[];
    veiculos: Array<{
        id: number;
        placa: string;
        modelo: string;
        e_contas: string | null;
    }>;
}
