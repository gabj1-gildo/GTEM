export interface SystemUser {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'gestor_frota' | 'atendente' | 'motorista' | 'monitor';
    motorista_id?: number | null;
    monitor_id?: number | null;
    motorista?: {
        id: number;
        nome: string;
        cpf?: string;
    } | null;
    monitor?: {
        id: number;
        nome: string;
    } | null;
    ativo: boolean;
    cpf?: string | null;
    telefone?: string | null;
    created_at?: string;
    is_online?: boolean;
    last_activity_human?: string;
    active_sessions_count?: number;
    ip_address?: string | null;
}

export interface UserStats {
    total: number;
    ativos?: number;
    inativos?: number;
    online?: number;
    admins: number;
    gestores_frota: number;
    atendentes: number;
    motoristas?: number;
    monitores: number;
    convites_pendentes?: number;
}

export interface UserFormData {
    id?: number;
    name: string;
    email: string;
    password?: string;
    password_confirmation?: string;
    role: 'admin' | 'gestor_frota' | 'atendente' | 'motorista' | 'monitor';
    motorista_id?: number | null;
    monitor_id?: number | null;
    ativo: boolean;
    cpf?: string | null;
    telefone?: string | null;
}

export interface UserOptions {
    motoristas: Array<{ id: number; nome: string; cpf?: string }>;
    monitores: Array<{ id: number; nome: string }>;
}
