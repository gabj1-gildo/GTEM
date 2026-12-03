export interface AnoLetivoItem {
    id: number;
    ano: number;
    nome: string;
    data_inicio: string;
    data_fim: string;
    dias_letivos: number;
    ativo: boolean;
    permite_rematricula: boolean;
    status: 'PLANEJAMENTO' | 'ABERTO' | 'ENCERRADO';
    total_matriculas?: number;
    total_espera?: number;
    created_at?: string;
    updated_at?: string;
}

export interface AnoLetivoStats {
    ano_ativo: number;
    total_anos: number;
    rematriculas_abertas: number;
    total_matriculas_ativo: number;
}
