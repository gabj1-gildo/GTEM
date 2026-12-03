export type VehicleType = 'ONIBUS' | 'MICROONIBUS' | 'VAN' | 'PASSEIO' | 'CAMINHAO' | 'MOTO';
export type VehicleStatus = 'OPERACIONAL' | 'MANUTENCAO' | 'INATIVO';
export type FleetType = 'PROPRIA' | 'TERCEIRIZADA';

export interface ControleOleoData {
    id: number;
    veiculo_id: number;
    km_ultima_troca: number;
    km_proxima_troca: number;
    intervalo_recomendado_km: number;
    data_ultima_troca?: string | null;
    especificacao_oleo?: string | null;
}

export interface OrdemManutencaoData {
    id: number;
    numero_ordem: string;
    tipo_manutencao: 'PREVENTIVA' | 'CORRETIVA';
    descricao_servico: string;
    oficina_prestador?: string | null;
    valor_total: number;
    km_no_momento?: number | null;
    data_ordem: string;
    data_conclusao?: string | null;
    status: 'SOLICITADA' | 'EM_ANDAMENTO' | 'CONCLUIDA' | 'CANCELADA';
}

export interface Vehicle {
    id: number;
    e_contas: string | null;
    placa: string;
    renavam: string | null;
    chassi: string | null;
    marca: string;
    modelo: string;
    ano_fabricacao: number;
    cor: string | null;
    tipo: VehicleType;
    capacidade_passageiros: number;
    capacidade_tanque: number;
    frota: FleetType;
    km_inicial: number;
    km_atual: number;
    intervalo_km_troca_oleo: number;
    intervalo_meses_troca_oleo: number;
    seguro_ativo: boolean;
    seguradora: string | null;
    apolice_seguro: string | null;
    vencimento_seguro: string | null;
    autorizado_viagem: boolean;
    status: VehicleStatus;
    controle_oleo?: ControleOleoData | null;
    linhas?: Array<{ id: number; nome: string; tipo_itinerario: string }>;
    ordens_manutencao_count?: number;
    ordens_manutencao?: OrdemManutencaoData[];
}

export interface VehiclePagination {
    data: Vehicle[];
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

export interface VehicleStats {
    total: number;
    operacionais: number;
    manutencao: number;
    inativos: number;
    alerta_oleo: number;
}

export interface VehicleFilters {
    search?: string | null;
    tipo?: string | null;
    status?: string | null;
    frota?: string | null;
}
