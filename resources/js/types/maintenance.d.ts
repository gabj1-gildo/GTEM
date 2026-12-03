export type MaintenanceType = 'PREVENTIVA' | 'CORRETIVA';
export type OilStatusType = 'VENCIDO' | 'ATENCAO' | 'REGULAR';

export interface MaintenanceOrder {
    id: number;
    veiculo_id: number;
    numero_ordem: string | null;
    servico_executado: string;
    tipo_manutencao: MaintenanceType;
    fase: 'PENDENTE' | 'EM_ANDAMENTO' | 'FINALIZADA';
    oficina_fornecedor: string;
    data_servico: string;
    km_momento: number | null;
    valor_pecas: number;
    valor_servicos: number;
    valor_total: number;
    observacoes: string | null;
    veiculo?: {
        id: number;
        placa: string;
        modelo: string;
        km_atual?: number;
        km_proxima_troca?: number;
        saldo_km?: number;
        status_oleo?: OilStatusType;
    };
}

export interface MaintenancePagination {
    data: MaintenanceOrder[];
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

export interface MaintenanceStats {
    total_investido: number;
    total_ordens: number;
    total_preventivas: number;
    total_corretivas: number;
    alertas_oleo: number;
    oleo_vencidos?: number;
    oleo_atencao?: number;
    oleo_regular?: number;
}

export interface MaintenanceFilters {
    search?: string | null;
    veiculo_id?: string | number | null;
    tipo?: string | null;
    status_oleo?: '' | 'ALERTA' | 'VENCIDO' | 'ATENCAO' | 'REGULAR' | string | null;
    data_inicio?: string | null;
    data_fim?: string | null;
}

export interface MaintenanceVehicleOption {
    id: number;
    placa: string;
    modelo: string;
    km_atual?: number;
    km_proxima_troca?: number;
    km_ultima_troca?: number | null;
    data_ultima_troca?: string | null;
    saldo_km?: number;
    status_oleo?: OilStatusType;
}
