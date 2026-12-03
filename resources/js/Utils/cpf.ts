/**
 * Validação lógica real do algoritmo de CPF (Módulo 11).
 */
export function isValidCpf(rawCpf: string | null | undefined): boolean {
    if (!rawCpf) return false;

    const cpf = rawCpf.replace(/\D/g, '');

    if (cpf.length !== 11) return false;

    // Rejeita sequências repetidas como 111.111.111-11
    if (/^(\d)\1{10}$/.test(cpf)) return false;

    // 1º dígito verificador
    let sum = 0;
    for (let i = 0; i < 9; i++) {
        sum += parseInt(cpf.charAt(i), 10) * (10 - i);
    }
    let remainder = sum % 11;
    const digit1 = remainder < 2 ? 0 : 11 - remainder;

    if (parseInt(cpf.charAt(9), 10) !== digit1) return false;

    // 2º dígito verificador
    sum = 0;
    for (let i = 0; i < 10; i++) {
        sum += parseInt(cpf.charAt(i), 10) * (11 - i);
    }
    remainder = sum % 11;
    const digit2 = remainder < 2 ? 0 : 11 - remainder;

    return parseInt(cpf.charAt(10), 10) === digit2;
}

/**
 * Aplica máscara de CPF: 000.000.000-00
 */
export function maskCpf(value: string): string {
    const digits = value.replace(/\D/g, '').slice(0, 11);
    return digits
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
}

/**
 * Aplica máscara de CEP: 00000-000
 */
export function maskCep(value: string): string {
    const digits = value.replace(/\D/g, '').slice(0, 8);
    return digits.replace(/(\d{5})(\d)/, '$1-$2');
}

/**
 * Aplica máscara de telefone: (38) 99999-9999 ou (38) 3749-0000
 */
export function maskPhone(value: string): string {
    const digits = value.replace(/\D/g, '').slice(0, 11);
    if (digits.length <= 10) {
        return digits
            .replace(/(\d{2})(\d)/, '($1) $2')
            .replace(/(\d{4})(\d)/, '$1-$2');
    }
    return digits
        .replace(/(\d{2})(\d)/, '($1) $2')
        .replace(/(\d{5})(\d)/, '$1-$2');
}

/**
 * Consulta CEP na API pública ViaCEP
 */
export async function fetchViaCep(rawCep: string): Promise<{
    logradouro: string;
    bairro: string;
    localidade: string;
    uf: string;
} | null> {
    const cep = rawCep.replace(/\D/g, '');
    if (cep.length !== 8) return null;

    try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
        if (!response.ok) return null;

        const data = await response.json();
        if (data.erro) return null;

        return {
            logradouro: data.logradouro || '',
            bairro: data.bairro || '',
            localidade: data.localidade || 'Pirapora',
            uf: data.uf || 'MG',
        };
    } catch {
        return null;
    }
}
