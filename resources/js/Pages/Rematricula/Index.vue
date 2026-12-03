<script setup lang="ts">
import type {
    BairroItem,
    EscolaItem,
    LinhaItem,
    RematriculaGuardianData,
    RematriculaProtocolResult,
    RematriculaSearchPayload,
} from '@/types/rematricula';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

import PortalFamiliaFaqModal from './Partials/PortalFamiliaFaqModal.vue';
import PortalFamiliaFooter from './Partials/PortalFamiliaFooter.vue';
import PortalFamiliaHeader from './Partials/PortalFamiliaHeader.vue';
import PortalFamiliaHero from './Partials/PortalFamiliaHero.vue';
import PortalFamiliaRoutesModal from './Partials/PortalFamiliaRoutesModal.vue';
import RematriculaFamilyStep from './Partials/RematriculaFamilyStep.vue';
import RematriculaSearchStep from './Partials/RematriculaSearchStep.vue';
import RematriculaSuccessStep from './Partials/RematriculaSuccessStep.vue';
import RematriculaTrackingStep from './Partials/RematriculaTrackingStep.vue';

defineProps<{
    linhas: LinhaItem[];
    escolas: EscolaItem[];
    bairros: BairroItem[];
}>();

// Estado das abas e modais
const activeTab = ref<'apply' | 'track'>('apply');
const currentStep = ref(1);
const showRoutesModal = ref(false);
const showFaqModal = ref(false);

// Estado de busca e envio
const searchLoading = ref(false);
const searchError = ref<string | null>(null);
const searchedCpf = ref<string>('');
const currentGuardian = ref<RematriculaGuardianData | null>(null);
const submitLoading = ref(false);
const protocolResult = ref<RematriculaProtocolResult | null>(null);
const selectedTrackingProtocol = ref<string | undefined>(undefined);

const openProtocolTracking = (protocolo?: string) => {
    selectedTrackingProtocol.value = protocolo || protocolResult.value?.protocolo;
    activeTab.value = 'track';
};

const handleSearch = async (payload: RematriculaSearchPayload) => {
    searchLoading.value = true;
    searchError.value = null;
    try {
        const res = await fetch(route('rematricula.consultar'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify(payload),
        });

        if (res.ok) {
            searchedCpf.value = payload.cpf;
            currentGuardian.value = await res.json();
            currentStep.value = 2;
        } else {
            const err = await res.json();
            searchError.value = err.errors?.acesso?.[0] || err.message || 'Dados cadastrais não conferem.';
        }
    } catch (e) {
        searchError.value = 'Falha ao conectar com os servidores da SEMED. Tente novamente.';
    } finally {
        searchLoading.value = false;
    }
};

const handleSubmit = async (payload: any) => {
    submitLoading.value = true;
    try {
        const res = await fetch(route('rematricula.enviar'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify(payload),
        });

        if (res.ok) {
            protocolResult.value = await res.json();
            currentStep.value = 3;
        } else {
            alert('Ocorreu um erro ao processar sua rematrícula. Verifique os campos informados.');
        }
    } catch (e) {
        alert('Erro de comunicação com os servidores. Tente novamente.');
    } finally {
        submitLoading.value = false;
    }
};

const handleNewRequest = () => {
    currentGuardian.value = null;
    protocolResult.value = null;
    searchError.value = null;
    searchedCpf.value = '';
    currentStep.value = 1;
};
</script>

<template>
    <Head title="Portal da Família — Transporte Escolar Municipal (GTEM Pirapora/MG)" />

    <div class="flex min-h-screen flex-col bg-[#F8FAFC] font-sans text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-100 selection:bg-amber-400 selection:text-slate-950 w-full max-w-full overflow-x-hidden">
        <!-- 1. Barra Superior Institucional -->
        <PortalFamiliaHeader
            @open-routes="showRoutesModal = true"
            @open-faq="showFaqModal = true"
        />

        <!-- 2. Sub-cabeçalho Corporativo e Navegação por Abas -->
        <PortalFamiliaHero
            :step="currentStep"
            :active-tab="activeTab"
            @change-tab="activeTab = $event"
            @open-routes="showRoutesModal = true"
            @open-faq="showFaqModal = true"
        />

        <!-- 3. Área de Conteúdo Ampla (max-w-7xl) -->
        <main class="flex-1 w-full max-w-full px-4 py-6 sm:px-6 sm:py-8 lg:px-8 overflow-x-hidden">
            <div class="mx-auto max-w-7xl w-full">
                <!-- ABA: Acompanhamento de Protocolo -->
                <RematriculaTrackingStep
                    v-if="activeTab === 'track'"
                    :initial-protocol="selectedTrackingProtocol || protocolResult?.protocolo"
                    :initial-cpf="searchedCpf || undefined"
                    @back-to-apply="activeTab = 'apply'"
                />

                <!-- ABA: Fluxo de Rematrícula Familiar -->
                <template v-else>
                    <!-- Passo 1: Identificação Cadastral (CPF + Código Familiar) -->
                    <RematriculaSearchStep
                        v-if="currentStep === 1"
                        :loading="searchLoading"
                        :error-message="searchError"
                        @search="handleSearch"
                    />

                    <!-- Passo 2: Dependentes, Escolas & Rotas -->
                    <RematriculaFamilyStep
                        v-else-if="currentStep === 2 && currentGuardian"
                        :guardian="currentGuardian"
                        :linhas="linhas"
                        :escolas="escolas"
                        :bairros="bairros"
                        :loading="submitLoading"
                        @back="currentStep = 1"
                        @submit="handleSubmit"
                        @track-protocol="openProtocolTracking"
                    />

                    <!-- Passo 3: Confirmação e Recibo Digital Oficial -->
                    <RematriculaSuccessStep
                        v-else-if="currentStep === 3 && protocolResult"
                        :result="protocolResult"
                        @new-request="handleNewRequest"
                        @track-request="openProtocolTracking()"
                    />
                </template>
            </div>
        </main>

        <!-- 4. Modais de Apoio e Transparência -->
        <PortalFamiliaRoutesModal
            :show="showRoutesModal"
            :linhas="linhas"
            :bairros="bairros"
            :escolas="escolas"
            @close="showRoutesModal = false"
        />

        <PortalFamiliaFaqModal
            :show="showFaqModal"
            @close="showFaqModal = false"
        />

        <!-- 5. Rodapé Institucional Padronizado -->
        <PortalFamiliaFooter />
    </div>
</template>
