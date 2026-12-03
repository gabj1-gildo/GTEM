export interface ResponsavelData {
    id: number;
    nome: string;
    cpf: string | null;
    telefone_principal: string;
    endereco_residencial: string;
    bairro_comunidade: string;
    zona: 'RURAL' | 'URBANA';
    codigo_acesso?: string | null;
    data_nascimento?: string | null;
}

export interface MatriculaData {
    id: number;
    aluno_id: number;
    linha_id: number;
    escola_id: number;
    ano_letivo: number;
    numero_termo_anual: string;
    identificador_matricula?: string | null;
    turno: 'MANHA' | 'TARDE' | 'NOITE' | 'INTEGRAL';
    serie: string | null;
    ponto_embarque: string | null;
    status_vaga: 'ATIVA' | 'FILA_ESPERA' | 'CANCELADA' | 'RENOVADA';
    data_inicio: string;
    termo_assinado_path?: string | null;
    termo_assinado_em?: string | null;
    termo_recebido_por_user_id?: number | null;
    termo_recebido_por?: { id: number; name: string } | null;
    linha?: {
        id: number;
        nome: string;
        tipo_itinerario: string;
        veiculo?: { placa: string; modelo: string; capacidade_passageiros: number } | null;
        motorista_titular?: { nome: string } | null;
    };
    escola?: {
        id: number;
        nome: string;
        rede: string;
    };
    faltas_consecutivas?: number;
}

export interface Student {
    id: number;
    responsavel_id: number;
    nome: string;
    cpf: string | null;
    data_nascimento: string;
    sexo?: 'MASCULINO' | 'FEMININO' | 'OUTRO' | 'NAO_INFORMADO' | null;
    matricula_escolar: string | null;
    cor_raca: string | null;
    nome_mae?: string | null;
    nome_pai?: string | null;
    parentesco_responsavel?: 'MAE' | 'PAI' | 'PADRASTO' | 'MADRASTA' | 'AVO' | 'IRMAO' | 'OUTRO' | null;
    cep?: string | null;
    endereco?: string | null;
    numero?: string | null;
    complemento?: string | null;
    bairro?: string | null;
    cidade?: string | null;
    telefone_contato?: string | null;
    telefone_contato_2?: string | null;
    necessidades_especiais: boolean;
    detalhes_medicos: string | null;
    status: 'ATIVO' | 'EM_ESPERA' | 'TRANSFERIDO' | 'DESISTENTE' | 'CANCELADO_15_FALTAS';
    responsavel?: ResponsavelData;
    matricula_ativa?: MatriculaData | null;
    matriculas_transporte?: MatriculaData[];
}

export interface StudentPagination {
    data: Student[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

export interface StudentStats {
    total: number;
    ativos: number;
    fila_espera: number;
    pcd: number;
    ano_letivo?: number;
}

export interface StudentFilters {
    search?: string | null;
    linha_id?: string | number | null;
    escola_id?: string | number | null;
    status?: string | null;
    status_termo?: string | null;
    zona?: string | null;
    ano_letivo?: string | number | null;
}

export interface TermoEmitidoPayload {
    aluno_id: number;
    aluno_nome: string;
    matricula_id: number;
    responsavel_nome: string;
    codigo_acesso?: string | null;
    identificador_matricula?: string | null;
    numero_termo_anual: string;
    protocolo: string;
    ano_letivo: number;
    linha_nome: string;
    escola_nome: string;
}

export interface LinhaOption {
    id: number;
    nome: string;
    tipo_itinerario: string;
    capacidade?: number;
    alunos_matriculados?: number;
    vagas_restantes?: number;
    is_lotada?: boolean;
}

export interface EscolaOption {
    id: number;
    nome: string;
    rede: string;
    turnos_disponiveis?: string[] | null;
    series_disponiveis?: string[] | null;
}

export interface BairroOption {
    id: number;
    nome: string;
    zona: 'URBANA' | 'RURAL';
}

export interface AnoLetivoOption {
    id: number;
    ano: number;
    nome: string;
    ativo: boolean;
    status: string;
}
