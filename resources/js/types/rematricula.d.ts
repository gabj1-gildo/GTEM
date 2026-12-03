export interface RematriculaChildItem {
    aluno_id: number;
    nome: string;
    data_nascimento: string;
    escola_id: number;
    linha_id: number | null;
    turno: 'MANHA' | 'TARDE' | 'INTEGRAL';
    serie: string;
    ponto_embarque: string;
    selecionado: boolean;
}

export interface RematriculaExistingRequestItem {
    id: number;
    aluno_id: number;
    aluno_nome: string;
    escola_nome: string;
    linha_nome: string;
    turno: string;
    serie?: string | null;
    status: string;
}

export interface RematriculaExistingRequestSummary {
    id: number;
    protocolo: string;
    ano_letivo_alvo: number;
    status: string;
    status_label: string;
    data_envio: string;
    observacoes?: string | null;
    itens: RematriculaExistingRequestItem[];
}

export interface RematriculaGuardianData {
    id: number;
    nome: string;
    cpf: string | null;
    codigo_acesso?: string;
    telefone_principal: string;
    endereco_residencial: string;
    bairro_comunidade: string;
    zona: 'RURAL' | 'URBANA';
    filhos: RematriculaChildItem[];
    solicitacoes_recentes?: RematriculaExistingRequestSummary[];
}

export interface RematriculaSearchPayload {
    cpf: string;
    codigo_acesso: string;
}

export interface RematriculaProtocolResult {
    protocolo: string;
    data_solicitacao: string;
    responsavel_nome: string;
    total_filhos: number;
    itens: Array<{
        id?: number;
        aluno_id?: number;
        aluno_nome: string;
        escola_nome: string;
        linha_nome: string;
        turno: string;
    }>;
}

export interface BairroItem {
    id: number;
    nome: string;
    zona: 'URBANA' | 'RURAL';
}

export interface EscolaItem {
    id: number;
    nome: string;
    rede: string;
    turnos_disponiveis?: string[] | null;
    series_disponiveis?: string[] | null;
}

export interface LinhaItem {
    id: number;
    nome: string;
    tipo_itinerario: string;
    turno?: string | null;
    capacidade_total?: number;
    bairros?: Array<{
        id: number;
        nome: string;
        zona: string;
        pivot?: {
            turno?: string | null;
        };
    }>;
    escolas?: Array<{
        id: number;
        nome: string;
    }>;
}

export interface RematriculaTrackingTimeline {
    step: number;
    titulo: string;
    descricao: string;
    data: string | null;
    concluido: boolean;
    alerta?: boolean;
}

export interface RematriculaTrackingDependent {
    id: number;
    aluno_id: number;
    aluno_nome: string;
    escola_nome: string;
    linha_nome: string;
    linha_veiculo?: string | null;
    turno: string;
    serie?: string | null;
    status: string;
    status_label: string;
    posicao_fila?: number | null;
    numero_termo?: string | null;
}

export interface RematriculaTrackingResult {
    protocolo: string;
    ano_letivo_alvo: number;
    data_envio: string;
    status: string;
    status_label: string;
    status_badge_variant: string;
    responsavel_nome: string;
    responsavel_cpf_mascarado: string;
    bairro_comunidade: string;
    homologado_em: string | null;
    observacoes_semed: string | null;
    timeline: RematriculaTrackingTimeline[];
    dependentes: RematriculaTrackingDependent[];
}
