/**
 * Formatadores padronizados para o GTEM
 * Suporte a CPF, Placas Mercosul/Antiga, Moeda R$, KM e Datas
 */

export function useFormatters() {
    function formatCpf(value: string | number | null | undefined): string {
        if (!value) return '-';
        const str = String(value);
        if (str.includes('*')) return str;
        const clean = str.replace(/\D/g, '').padStart(11, '0');
        if (clean.length !== 11) return str;
        return clean.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
    }

    function formatPlaca(value: string | null | undefined): string {
        if (!value) return '-';
        const clean = value.trim().toUpperCase().replace(/[^A-Z0-9]/g, '');
        if (clean.length === 7) {
            // Padrão antigo: AAA-9999 ou Mercosul: AAA9A99
            return clean.replace(/([A-Z]{3})([0-9A-Z]{4})/, '$1-$2');
        }
        return value.toUpperCase();
    }

    function formatCurrency(value: number | string | null | undefined): string {
        if (value === null || value === undefined || value === '') return 'R$ 0,00';
        const num = typeof value === 'string' ? parseFloat(value.replace(',', '.')) : value;
        if (isNaN(num)) return 'R$ 0,00';
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL',
        }).format(num);
    }

    function formatKm(value: number | string | null | undefined): string {
        if (value === null || value === undefined || value === '') return '0 KM';
        const num = typeof value === 'string' ? parseInt(value.replace(/\D/g, ''), 10) : value;
        if (isNaN(num)) return '0 KM';
        return `${new Intl.NumberFormat('pt-BR').format(num)} KM`;
    }

    function formatDate(value: string | null | undefined): string {
        if (!value) return '-';
        const date = new Date(value);
        if (isNaN(date.getTime())) return value;
        return new Intl.DateTimeFormat('pt-BR', { timeZone: 'UTC' }).format(date);
    }

    function formatPhone(value: string | null | undefined): string {
        if (!value) return '-';
        const clean = String(value).replace(/\D/g, '');
        if (clean.length === 11) {
            return clean.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
        } else if (clean.length === 10) {
            return clean.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
        }
        return value;
    }

    function formatNumber(value: number | string | null | undefined, decimals = 2): string {
        if (value === null || value === undefined || value === '') return '0';
        const num = typeof value === 'string' ? parseFloat(value) : value;
        if (isNaN(num)) return '0';
        return new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: decimals }).format(num);
    }

    return {
        formatCpf,
        formatPlaca,
        formatCurrency,
        formatKm,
        formatDate,
        formatPhone,
        formatNumber,
    };
}
