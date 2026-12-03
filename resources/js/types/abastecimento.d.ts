export type TipoCombustivel =
    | 'DIESEL_S10'
    | 'DIESEL_S500'
    | 'GASOLINA_COMUM'
    | 'GASOLINA_ADITIVADA'
    | 'ETANOL'
    | 'ARLA_32';

export interface AbastecimentoItem {
    id: number;
    veiculo_id: number;
    motorista_id: number | null;
    user_id: number | null;
    data_abastecimento: string;
    hora_abastecimento: string | null;
    hodometro_km: number;
    tipo_combustivel: TipoCombustivel;
    quantidade_litros: number;
    valor_unitario: number;
    valor_total: number;
    posto_combustivel: string;
    numero_requisicao: string | null;
    cupom_fiscal: string | null;
    tanque_cheio: boolean;
    km_rodados: number | null;
    consumo_medio_kml: number | null;
    observacoes: string | null;
    created_at?: string;
    veiculo?: {
        id: number;
        placa: string;
        modelo: string;
        marca?: string;
        frota?: string;
        capacidade_tanque?: number | null;
    };
    motorista?: {
        id: number;
        nome: string;
        categoria_cnh?: string;
    } | null;
    user?: {
        id: number;
        name: string;
    } | null;
}

export interface AbastecimentoPagination {
    data: AbastecimentoItem[];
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

export interface AbastecimentoStats {
    total_gasto: number;
    total_litros: number;
    total_abastecimentos: number;
    media_consumo_kml: number;
    periodo_rotulo: string;
    veiculo_destaque?: {
        placa: string;
        modelo: string;
        total_valor: number;
    } | null;
}

export interface AbastecimentoFilters {
    search?: string | null;
    veiculo_id?: string | number | null;
    motorista_id?: string | number | null;
    tipo_combustivel?: string | null;
    data_inicio?: string | null;
    data_fim?: string | null;
}

export interface AbastecimentoVehicleOption {
    id: number;
    placa: string;
    modelo: string;
    tipo?: string;
    capacidade_tanque?: number | null;
}

export interface AbastecimentoDriverOption {
    id: number;
    nome: string;
    categoria_cnh?: string;
}

export interface FuelTypeOption {
    value: string;
    label: string;
}
