<script setup lang="ts">
import StatWidget from '@/Components/StatWidget.vue';
import { useFormatters } from '@/Composables/useFormatters';
import type { DashboardMetrics } from '@/types/dashboard';
import { usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bus,
    CheckCircle2,
    CircleDollarSign,
    GraduationCap,
    MapPin,
    Wrench,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    metrics: DashboardMetrics;
}>();

const { formatCurrency } = useFormatters();
const page = usePage<any>();
const role = computed(() => page.props.auth?.user?.role || 'admin');
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- CASO 1: GESTOR DE FROTA / MANUTENÇÃO -->
        <template v-if="role === 'gestor_frota'">
            <StatWidget
                title="Frota total"
                :value="metrics.total_veiculos"
                description="Veículos cadastrados"
                variant="blue"
            >
                <template #icon>
                    <Bus class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Disponibilidade da frota"
                :value="metrics.veiculos_operacionais"
                description="Veículos operacionais"
                variant="emerald"
            >
                <template #icon>
                    <CheckCircle2 class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Veículos em oficina"
                :value="metrics.veiculos_manutencao"
                description="Manutenção em andamento"
                variant="amber"
            >
                <template #icon>
                    <Wrench class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Investimento em frota"
                :value="formatCurrency(metrics.total_gasto_manutencao)"
                description="Ordens de manutenção"
                variant="slate"
            >
                <template #icon>
                    <CircleDollarSign class="h-6 w-6" />
                </template>
            </StatWidget>
        </template>

        <!-- CASO 2: MOTORISTA -->
        <template v-else-if="role === 'motorista'">
            <StatWidget
                title="Passageiros vinculados"
                :value="metrics.total_alunos"
                description="Alunos nas suas linhas"
                variant="blue"
            >
                <template #icon>
                    <GraduationCap class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Minhas linhas"
                :value="metrics.total_linhas"
                description="Rotas sob sua escala"
                variant="emerald"
            >
                <template #icon>
                    <MapPin class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Meus veículos"
                :value="metrics.total_veiculos"
                description="Veículos da sua escala"
                variant="slate"
            >
                <template #icon>
                    <Bus class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Alertas do veículo"
                :value="metrics.alerta_oleo_count"
                description="Revisões de óleo pendentes"
                :variant="metrics.alerta_oleo_count > 0 ? 'amber' : 'emerald'"
            >
                <template #icon>
                    <AlertTriangle class="h-6 w-6" />
                </template>
            </StatWidget>
        </template>

        <!-- CASO 3: MONITOR -->
        <template v-else-if="role === 'monitor'">
            <StatWidget
                title="Passageiros vinculados"
                :value="metrics.total_alunos"
                description="Alunos nas suas linhas"
                variant="blue"
            >
                <template #icon>
                    <GraduationCap class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Minhas linhas"
                :value="metrics.total_linhas"
                description="Rotas monitoradas"
                variant="emerald"
            >
                <template #icon>
                    <MapPin class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Lotação estimada"
                :value="metrics.linhas_ocupacao.reduce((acc, l) => acc + l.alunos_matriculados, 0)"
                description="Total embarques esperados"
                variant="amber"
            >
                <template #icon>
                    <CheckCircle2 class="h-6 w-6" />
                </template>
            </StatWidget>
        </template>

        <!-- CASO 4: ADMIN E ATENDENTE ADMINISTRATIVO -->
        <template v-else>
            <StatWidget
                title="Estudantes transportados"
                :value="metrics.total_alunos"
                description="Matrículas ativas"
                variant="blue"
            >
                <template #icon>
                    <GraduationCap class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Frota municipal"
                :value="metrics.total_veiculos"
                description="Veículos cadastrados"
                variant="emerald"
            >
                <template #icon>
                    <Bus class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Rotas e itinerários"
                :value="metrics.total_linhas"
                description="Linhas ativas"
                variant="amber"
            >
                <template #icon>
                    <MapPin class="h-6 w-6" />
                </template>
            </StatWidget>

            <StatWidget
                title="Investimento em frota"
                :value="formatCurrency(metrics.total_gasto_manutencao)"
                description="Ordens de serviço executadas"
                variant="slate"
            >
                <template #icon>
                    <CircleDollarSign class="h-6 w-6" />
                </template>
            </StatWidget>
        </template>
    </div>
</template>
