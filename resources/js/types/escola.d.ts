export interface EscolaItem {
    id: number;
    nome: string;
    codigo_inep: string | null;
    rede: 'MUNICIPAL' | 'ESTADUAL' | 'FEDERAL' | 'PRIVADA';
    telefone: string | null;
    endereco: string | null;
    turnos_disponiveis: Array<'MANHA' | 'TARDE' | 'INTEGRAL' | 'NOITE'>;
    series_disponiveis: string[];
    turnos_atendidos?: string | null;
    series_atendidas?: string | null;
    status: 'ATIVA' | 'INATIVA';
    alunos_count?: number;
    linhas?: Array<{
        id: number;
        nome: string;
        tipo_itinerario: string;
    }>;
    created_at?: string;
    updated_at?: string;
}

export interface EscolaPagination {
    data: EscolaItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

export interface EscolaFilters {
    search?: string | null;
    rede?: string | null;
    status?: string | null;
    [key: string]: any;
}

export interface EscolaStats {
    total_escolas: number;
    escolas_ativas: number;
    rede_municipal: number;
    rede_estadual: number;
    total_bairros: number;
}
