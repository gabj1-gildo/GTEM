export interface User {
    id: number;
    name: string;
    email: string;
    role?: 'admin' | 'gestor_frota' | 'atendente' | 'motorista' | 'monitor';
    ativo?: boolean;
    cpf?: string | null;
    telefone?: string | null;
    email_verified_at?: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
};
