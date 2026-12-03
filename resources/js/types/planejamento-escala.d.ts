export interface DayInfo {
    dia: number;
    data: string;
    dia_semana: string;
    is_fim_semana: boolean;
    is_hoje: boolean;
}

export interface EscalaSlot {
    id: number;
    data: string;
    turno: string;
    tipo_dia: string;
    status: 'CONFIRMADA' | 'PENDENTE_SUBSTITUTO' | 'CANCELADA';
    motorista_id: number;
    motorista_nome: string;
    is_substituto: boolean;
    motorista_titular_id?: number | null;
    motorista_titular_nome?: string | null;
    motivo_substituicao?: string | null;
    monitor_id?: number | null;
    monitor_nome?: string | null;
    veiculo_placa: string;
}

export interface LineGridRow {
    id: number;
    nome: string;
    tipo_itinerario: string;
    turno: string;
    veiculo_placa: string;
    motorista_titular: {
        id: number;
        nome: string;
    } | null;
    monitor_titular?: {
        id: number;
        nome: string;
    } | null;
    escalas_por_dia: Record<string, EscalaSlot>;
}

export interface PlanningPeriod {
    ano: number;
    mes: number;
    mes_nome: string;
    rotulo: string;
}

export interface PlanningStats {
    total_escalas: number;
    total_titulares: number;
    total_substitutos: number;
    total_pendentes: number;
}

export interface PlanningFilters {
    ano: number;
    mes: number;
    linha_id?: string | number | null;
}

export interface PlanningOptions {
    linhas: Array<{ id: number; nome: string }>;
    motoristas: Array<{ id: number; nome: string; categoria_cnh?: string }>;
    monitores: Array<{ id: number; nome: string; telefone?: string }>;
    meses: Array<{ value: number; label: string }>;
    anos: number[];
}
