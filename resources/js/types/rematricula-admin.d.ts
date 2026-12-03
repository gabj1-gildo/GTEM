export interface RematriculaItem {
    id: number;
    solicitacao_rematricula_id: number;
    aluno_id: number;
    escola_id: number;
    turno: string;
    serie: string | null;
    linha_id: number | null;
    status: 'PENDENTE' | 'HOMOLOGADO' | 'RECUSADO' | 'FILA_ESPERA';
    aluno?: {
        id: number;
        nome: string;
        data_nascimento: string;
        certidao_nascimento: string | null;
    };
    escola?: {
        id: number;
        nome: string;
        polo_regiao: string;
    };
    linha?: {
        id: number;
        nome: string;
        codigo_linha: string;
        capacidade_total: number;
    };
}

export interface RematriculaRequest {
    id: number;
    responsavel_id: number;
    protocolo: string;
    comprovante_residencia_path: string | null;
    status: 'PENDENTE' | 'HOMOLOGADO' | 'RECUSADO';
    homologado_por_user_id: number | null;
    homologado_em: string | null;
    observacoes: string | null;
    created_at: string;
    responsavel?: {
        id: number;
        nome: string;
        cpf: string;
        telefone_principal?: string | null;
        telefone?: string | null;
        endereco_residencial?: string | null;
        logradouro?: string | null;
        bairro_comunidade?: string | null;
        bairro?: string | null;
        numero?: string | null;
        codigo_acesso?: string | null;
        data_nascimento?: string | null;
    };
    homologado_por?: {
        id: number;
        name: string;
    };
    itens?: RematriculaItem[];
}

export interface RematriculaPagination {
    data: RematriculaRequest[];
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

export interface RematriculaStats {
    total_pendentes: number;
    total_homologadas: number;
    total_recusadas: number;
    total_alunos_atendidos: number;
}

export interface RematriculaFilters {
    search?: string | null;
    status?: string | null;
}
