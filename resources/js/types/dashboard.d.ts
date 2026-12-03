export interface RouteOccupancy {
    id: number;
    nome: string;
    tipo: string;
    veiculo_placa: string;
    veiculo_modelo: string;
    motorista: string;
    capacidade: number;
    alunos_matriculados: number;
    vagas_restantes: number;
    percentual_ocupacao: number;
}

export interface RecentMaintenance {
    id: number;
    placa: string;
    servico: string;
    oficina: string;
    data: string;
    valor_total: number;
    tipo: string;
}

export interface RadarAlert {
    tipo: 'OLEO' | 'CNH';
    nivel: 'CRITICO' | 'ALTO' | 'ATENCAO' | 'MEDIO';
    titulo: string;
    subtitulo: string;
    entidade_id: number;
}

export interface DashboardMetrics {
    total_alunos: number;
    total_veiculos: number;
    total_linhas: number;
    total_gasto_manutencao: number;
    veiculos_operacionais: number;
    veiculos_manutencao: number;
    total_abastecimentos_mes?: number;
    alerta_oleo_count: number;
    alerta_cnh_count: number;
    linhas_ocupacao: RouteOccupancy[];
    ultimas_manutencoes: RecentMaintenance[];
    alertas_radar: RadarAlert[];
}
