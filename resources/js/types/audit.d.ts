export interface AuditLogItem {
    id: number;
    user_id: number | null;
    user_name: string;
    user?: {
        id: number;
        name: string;
        email: string;
        role: string;
    };
    action: string;
    module: string;
    record_id: string | null;
    description: string;
    snapshot_before: Record<string, any> | null;
    snapshot_after: Record<string, any> | null;
    ip_address: string | null;
    created_at: string;
}

export interface AuditStats {
    total_eventos: number;
    eventos_hoje: number;
    total_operadores: number;
    modulo_mais_ativo: string;
}

export interface AuditFilters {
    search?: string;
    module?: string;
    action?: string;
    user_id?: string | number;
    date_from?: string;
    date_to?: string;
}

export interface AuditPagination {
    data: AuditLogItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

export interface AuditOptions {
    modules: string[];
    actions: string[];
    users: Array<{
        id: number;
        name: string;
        role: string;
    }>;
}
