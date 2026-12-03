export interface RouteVehicle {
    id: number;
    placa: string;
    modelo: string;
    capacidade: number;
    status: string;
}

export interface RouteDriver {
    id: number;
    nome: string;
    cnh: string;
    validade_cnh: string | null;
}

export interface RouteItem {
    id: number;
    nome: string;
    tipo_itinerario: 'RURAL' | 'URBANO';
    turno: 'MANHA' | 'TARDE' | 'NOITE' | 'INTEGRAL';
    ano_letivo?: number;
    linha_origem_id?: number | null;
    km_estimada: number | null;
    itinerario_fazendas_pontos: string | null;
    observacoes: string | null;
    veiculo: RouteVehicle | null;
    motorista: RouteDriver | null;
    bairros?: Array<{ id: number; nome: string; tipo: string; sentido: 'IDA' | 'VOLTA' | 'AMBOS' }>;
    escolas?: Array<{ id: number; nome: string; rede: string }>;
    capacidade: number;
    alunos_matriculados: number;
    alunos_espera: number;
    vagas_restantes: number;
    percentual_ocupacao: number;
    is_lotada: boolean;
}

export interface RouteStats {
    total: number;
    rurais: number;
    urbanas: number;
    lotadas: number;
    ano_letivo?: number;
    rotas_ano_anterior_count?: number;
}

export interface RouteFilters {
    search?: string | null;
    tipo?: string | null;
    ocupacao?: string | null;
}

export interface OptionVehicle {
    id: number;
    placa: string;
    modelo: string;
    tipo: string;
    capacidade_passageiros: number;
}

export interface OptionDriver {
    id: number;
    nome: string;
    categoria_cnh: string;
}

export interface OptionBairro {
    id: number;
    nome: string;
    tipo: string;
}

export interface OptionEscola {
    id: number;
    nome: string;
    rede: string;
}
