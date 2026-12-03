<script setup lang="ts">
import { computed } from 'vue';

/**
 * Conjunto de ícones da identidade visual GTEM (viewBox 24x24, traço de 1.7).
 * Herdam a cor via `currentColor`; o tamanho é controlado por classes (ex.: h-4 w-4).
 */
export type GtemIconName =
    | 'painel'
    | 'alunos'
    | 'escola'
    | 'comunidades'
    | 'matricula'
    | 'rematricula'
    | 'portal-familia'
    | 'frota'
    | 'rotas'
    | 'frequencia'
    | 'motoristas'
    | 'manutencao'
    | 'abastecimento'
    | 'ordem-servico'
    | 'zoneamento'
    | 'relatorios'
    | 'usuarios'
    | 'permissoes'
    | 'auditoria'
    | 'termo-assinado'
    | 'calendario'
    | 'notificacoes'
    | 'configuracoes'
    | 'pesquisar'
    | 'adicionar'
    | 'ajuda'
    | 'sair';

const props = defineProps<{
    name: GtemIconName;
}>();

const paths: Record<GtemIconName, string> = {
    painel:
        '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    alunos: '<path d="m2 8 10-5 10 5-10 5L2 8ZM6 10v6c4 3 8 3 12 0v-6M22 8v8M8 21h8"/>',
    escola:
        '<path d="m4 6 8-4 8 4v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6Z"/><path d="m2 6 10-4 10 4M6 10h3M15 10h3M6 14h3M15 14h3M10 20v-5h4v5"/>',
    comunidades:
        '<path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8ZM12 13a3 3 0 1 1 0-6 3 3 0 0 1 0 6Z"/>',
    matricula:
        '<path d="M12 3H5a2 2 0 0 0-2 2v15a1 1 0 0 0 1 1h11M8 3V2h5v3H8V3ZM7 10h6M7 14h4"/><circle cx="17" cy="16" r="5"/><path d="M17 13.5v5M14.5 16h5"/>',
    rematricula: '<path d="M20 9a8 8 0 1 0 0 7M20 3v6h-6M8 12l3 3 5-6"/>',
    'portal-familia':
        '<path d="m2 10 10-8 10 8M5 8v13h14V8M9 21v-4a3 3 0 0 1 6 0v4"/><circle cx="12" cy="11" r="2"/>',
    frota:
        '<rect x="4" y="3" width="16" height="16" rx="3"/><path d="M4 10h16M9 3v7M15 3v7M7 19v2M17 19v2M2 8v5M22 8v5M8 15h.01M16 15h.01"/>',
    rotas: '<circle cx="6" cy="5" r="2"/><circle cx="18" cy="19" r="2"/><path d="M8 5h8a4 4 0 0 1 0 8H8a3 3 0 0 0 0 6h8"/>',
    frequencia: '<rect x="4" y="4" width="16" height="17" rx="2"/><path d="M8 4V2h8v2M8 12l3 3 5-6"/>',
    motoristas:
        '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M4 8h16M10 13l-4 5M14 13l4 5M12 14v7"/>',
    manutencao: '<path d="m14 6 4-4a6 6 0 0 1-7 8L4 18a2 2 0 0 0 3 3l8-8a6 6 0 0 0 7-7l-4 4-4-4Z"/>',
    abastecimento:
        '<path d="M3 22h12M4 9h10M4 22V4a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v18M14 13h2a2 2 0 0 1 2 2v2a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V9.8a2 2 0 0 0-.6-1.4L19 6"/>',
    'ordem-servico':
        '<path d="M15 3H5a2 2 0 0 0-2 2v15a1 1 0 0 0 1 1h11M7 3V2h6v3H7V3ZM7 10h5M7 14h3M16 10l2-2a4 4 0 0 1-4 6l-4 5a1.4 1.4 0 0 0 2 2l5-5a4 4 0 0 0 5-5l-2 2-4-3Z"/>',
    zoneamento: '<path d="m3 5 6-3 6 3 6-3v17l-6 3-6-3-6 3V5ZM9 2v17M15 5v17"/>',
    relatorios:
        '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6ZM14 2v6h6M8 17v-3M12 17v-6M16 17v-4"/>',
    usuarios:
        '<circle cx="9" cy="7" r="3"/><path d="M3 21v-4a6 6 0 0 1 12 0v4M16 4a3 3 0 0 1 0 6M17 13a5 5 0 0 1 4 5v3"/>',
    permissoes: '<rect x="4" y="10" width="16" height="12" rx="2"/><path d="M7 10V7a5 5 0 0 1 10 0v3M12 15v3"/>',
    auditoria: '<path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6l9-4ZM8 12l3 3 5-6"/>',
    'termo-assinado':
        '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6ZM14 2v6h6M8 12h5M8 17l2-2 2 3 4-5"/>',
    calendario:
        '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 11h18M7 2v6M17 2v6M7 15h.01M12 15h.01M17 15h.01M7 18h.01M12 18h.01"/>',
    notificacoes: '<path d="M5 16v-5a7 7 0 0 1 14 0v5l2 2H3l2-2ZM9 21a3 3 0 0 0 6 0M12 2v2"/>',
    configuracoes:
        '<path d="M4 3v3M4 10v11M12 3v11M12 18v3M20 3v5M20 12v9"/><rect x="1.5" y="6" width="5" height="4" rx="1"/><rect x="9.5" y="14" width="5" height="4" rx="1"/><rect x="17.5" y="8" width="5" height="4" rx="1"/>',
    pesquisar: '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
    adicionar: '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M7 12h10"/>',
    ajuda: '<circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 1 1 4 2.83c-1 .34-1 1.17-1 2.17M12 17h.01"/>',
    sair: '<path d="M10 3H4a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h6M10 12h12M17 7l5 5-5 5"/>',
};

const markup = computed(() => paths[props.name]);
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        v-html="markup"
    />
</template>
