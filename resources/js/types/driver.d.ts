export interface Driver {
    id: number;
    nome: string;
    cpf: string;
    data_nascimento: string | null;
    matricula_funcional: string | null;
    numero_cnh: string;
    categoria_cnh: 'D' | 'AD' | 'AE';
    validade_cnh: string;
    validade_curso_transporte_escolar: string | null;
    validade_curso_passageiros: string | null;
    telefone: string | null;
    status: 'ATIVO' | 'AFASTADO' | 'FERIAS' | 'INATIVO';
    dias_cnh?: number;
    status_cnh?: 'REGULAR' | 'ALERTA' | 'CRITICO' | 'VENCIDA';
    dias_curso_transporte?: number | null;
    status_curso?: 'REGULAR' | 'ALERTA' | 'CRITICO' | 'VENCIDO' | 'PENDENTE';
    linhas?: Array<{
        id: number;
        nome: string;
        codigo_linha: string;
        motorista_titular_id: number | null;
    }>;
    user?: {
        id: number;
        name: string;
        email: string;
    } | null;
}

export interface DriverPagination {
    data: Driver[];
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

export interface DriverStats {
    total_motoristas: number;
    motoristas_ativos: number;
    cnh_vencidas: number;
    cnh_criticas: number;
    cnh_alerta: number;
    total_monitores: number;
    linhas_sem_motorista: number;
}

export interface RadarAlertItem {
    id: number;
    nome: string;
    cpf: string;
    categoria_cnh: string;
    validade_cnh: string;
    dias_cnh: number;
    status_cnh: 'VENCIDA' | 'CRITICO' | 'ALERTA' | 'REGULAR';
    curso_escolar: string;
    dias_curso?: number | null;
    status_curso?: 'REGULAR' | 'ALERTA' | 'CRITICO' | 'VENCIDO' | 'PENDENTE';
    alerta_principal: {
        tipo: 'CNH' | 'CURSO';
        texto: string;
        severidade: 'danger' | 'warning';
        prioridade: number;
    };
}

export interface DriverFilters {
    search?: string | null;
    status?: string | null;
    categoria_cnh?: string | null;
    status_cnh?: string | null;
}

export interface MonitorItem {
    id: number;
    nome: string;
    cpf?: string | null;
    matricula_funcional?: string | null;
    telefone?: string | null;
    status: 'ATIVO' | 'AFASTADO' | 'FERIAS' | 'INATIVO';
    linhas?: Array<{
        id: number;
        nome: string;
        monitor_titular_id: number | null;
    }>;
    user?: {
        id: number;
        name: string;
        email: string;
    } | null;
}

export interface LinhaOption {
    id: number;
    nome: string;
    codigo_linha: string;
    turno: string;
    veiculo_titular_id: number | null;
    motorista_titular_id: number | null;
}

export interface VeiculoOption {
    id: number;
    placa: string;
    modelo: string;
    tipo: string;
}

export interface EscalaItem {
    id: number;
    data: string;
    linha_id: number;
    veiculo_id: number;
    motorista_id: number;
    monitor_id?: number | null;
    turno: 'MANHA' | 'TARDE' | 'INTEGRAL';
    tipo_dia: 'DIA_UTIL' | 'SABADO_LETIVO' | 'EVENTO';
    observacoes?: string | null;
    linha?: { id: number; nome: string; codigo_linha: string };
    veiculo?: { id: number; placa: string; modelo: string };
    motorista?: { id: number; nome: string; categoria_cnh: string };
    monitor?: { id: number; nome: string } | null;
}
