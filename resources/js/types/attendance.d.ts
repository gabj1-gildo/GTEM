export interface AttendanceHistoryRecord {
    data: string;
    presente: boolean;
    justificativa: string | null;
}

export interface AttendanceSchoolOption {
    id: number;
    nome: string;
    rede?: string;
    bairro_comunidade?: string | null;
}

export interface StudentAttendanceItem {
    matricula_id: number;
    aluno_id: number;
    aluno_nome: string;
    escola_id?: number;
    escola_nome: string;
    turno: string;
    serie: string | null;
    ponto_embarque: string | null;
    responsavel_nome: string;
    responsavel_telefone: string;
    presente: boolean;
    justificativa: string | null;
    total_presencas?: number;
    total_faltas?: number;
    taxa_assiduidade?: number;
    faltas_consecutivas: number;
    risco_evasao: boolean;
    cancelado_15_faltas: boolean;
    historico?: AttendanceHistoryRecord[];
}

export interface AttendanceStudentConsultationItem {
    matricula_id: number;
    aluno_id: number;
    aluno_nome: string;
    escola_id: number;
    escola_nome: string;
    linha_id: number;
    linha_nome: string;
    turno: string;
    serie: string | null;
    ponto_embarque: string | null;
    responsavel_nome: string;
    responsavel_telefone: string;
    total_presencas: number;
    total_faltas: number;
    taxa_assiduidade: number;
    faltas_consecutivas: number;
    risco_evasao: boolean;
    cancelado_15_faltas: boolean;
    historico: AttendanceHistoryRecord[];
}

export interface AttendanceLineOption {
    id: number;
    nome: string;
    tipo_itinerario: string;
    turno?: string;
    veiculo_id?: number | null;
    veiculo_placa: string | null;
    veiculo_modelo: string | null;
    motorista_id?: number | null;
    motorista_nome: string | null;
    total_alunos: number;
    escolas_ids?: number[];
}

export interface AttendanceDriverOption {
    id: number;
    nome: string;
    cnh: string;
    categoria_cnh: string;
}

export interface AttendanceDailyStats {
    total_alunos: number;
    presentes: number;
    ausentes: number;
    taxa_presenca: number;
    alertas_evasao_rn03: number;
}

