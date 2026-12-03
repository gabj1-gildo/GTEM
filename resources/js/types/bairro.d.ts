export interface BairroLinhaSummary {
    id: number;
    nome: string;
    turno: string;
    tipo_itinerario: string;
}

export interface BairroItem {
    id: number;
    nome: string;
    zona: 'URBANA' | 'RURAL';
    linhas_count?: number;
    linhas?: BairroLinhaSummary[];
    created_at?: string;
    updated_at?: string;
}

export interface BairroStats {
    total: number;
    urbanos: number;
    rurais: number;
    atendidos: number;
}

export interface BairroFilters {
    search?: string;
    zona?: string;
}

export interface BairroPagination {
    data: BairroItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}
