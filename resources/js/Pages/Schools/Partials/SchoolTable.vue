<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import type { EscolaItem, EscolaPagination } from '@/types/escola';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Building2,
    Bus,
    Edit2,
    GraduationCap,
    MapPin,
    Phone,
    Trash2,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    escolas: EscolaPagination;
}>();

defineEmits<{
    (e: 'edit', escola: EscolaItem): void;
    (e: 'delete', escola: EscolaItem): void;
}>();

const page = usePage<any>();
const canManageSchools = computed(() => {
    const role = page.props.auth?.user?.role || 'atendente';
    return ['admin', 'atendente'].includes(role);
});
</script>

<template>
    <div class="rounded-md border border-slate-200/80 bg-white shadow-2xs dark:border-slate-800 dark:bg-slate-900 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="border-b border-slate-200/80 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
                    <tr>
                        <th class="py-3 px-4">Escola / Unidade</th>
                        <th class="py-3 px-4">Rede</th>
                        <th class="py-3 px-4">Turnos Atendidos</th>
                        <th class="py-3 px-4">Séries Oferecidas</th>
                        <th class="py-3 px-4 text-center">Alunos no Transporte</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium">
                    <tr
                        v-for="escola in escolas.data"
                        :key="escola.id"
                        class="hover:bg-slate-50/80 transition dark:hover:bg-slate-800/30"
                    >
                        <!-- 1. Nome e INEP -->
                        <td class="py-3 px-4">
                            <div class="flex items-start gap-2.5">
                                <div class="mt-0.5 rounded bg-blue-50 p-1.5 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                                    <Building2 class="h-4 w-4" />
                                </div>
                                <div>
                                    <span class="font-bold text-slate-900 dark:text-white block text-sm">
                                        {{ escola.nome }}
                                    </span>
                                    <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5">
                                        <span v-if="escola.codigo_inep">INEP: {{ escola.codigo_inep }}</span>
                                        <span v-if="escola.telefone">• Tel: {{ escola.telefone }}</span>
                                    </div>
                                    <span v-if="escola.endereco" class="text-[11px] text-slate-400 block line-clamp-1 mt-0.5">
                                        {{ escola.endereco }}
                                    </span>
                                </div>
                            </div>
                        </td>

                        <!-- 2. Rede -->
                        <td class="py-3 px-4 whitespace-nowrap">
                            <BaseBadge
                                :variant="escola.rede === 'MUNICIPAL' ? 'info' : escola.rede === 'ESTADUAL' ? 'neutral' : 'warning'"
                            >
                                {{ escola.rede }}
                            </BaseBadge>
                        </td>

                        <!-- 3. Turnos -->
                        <td class="py-3 px-4">
                            <div class="flex flex-wrap gap-1">
                                <span
                                    v-for="t in (escola.turnos_disponiveis || ['MANHA', 'TARDE'])"
                                    :key="t"
                                    class="inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider"
                                    :class="[
                                        t === 'MANHA' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' :
                                        t === 'TARDE' ? 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300' :
                                        'bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300'
                                    ]"
                                >
                                    {{ t === 'MANHA' ? 'Manhã' : t === 'TARDE' ? 'Tarde' : t === 'INTEGRAL' ? 'Integral' : t }}
                                </span>
                            </div>
                        </td>

                        <!-- 4. Séries -->
                        <td class="py-3 px-4 max-w-xs">
                            <div v-if="escola.series_disponiveis && escola.series_disponiveis.length > 0" class="flex flex-wrap gap-1">
                                <span
                                    v-for="(s, idx) in escola.series_disponiveis.slice(0, 4)"
                                    :key="s"
                                    class="inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    {{ s }}
                                </span>
                                <span
                                    v-if="escola.series_disponiveis.length > 4"
                                    class="inline-block rounded bg-slate-200/60 px-1.5 py-0.5 text-[10px] text-slate-600 dark:bg-slate-700 dark:text-slate-300"
                                >
                                    +{{ escola.series_disponiveis.length - 4 }}
                                </span>
                            </div>
                            <span v-else class="text-xs text-slate-400 italic">
                                Séries regulares
                            </span>
                        </td>

                        <!-- 5. Alunos -->
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <Users class="h-3.5 w-3.5 text-slate-400" />
                                {{ escola.alunos_count ?? 0 }}
                            </span>
                        </td>

                        <!-- 6. Status -->
                        <td class="py-3 px-4 whitespace-nowrap">
                            <BaseBadge :variant="escola.status === 'ATIVA' ? 'success' : 'neutral'">
                                {{ escola.status === 'ATIVA' ? 'Ativa' : 'Inativa' }}
                            </BaseBadge>
                        </td>

                        <!-- 7. Ações -->
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <div v-if="canManageSchools" class="flex items-center justify-end gap-1">
                                <BaseButton
                                    variant="outline"
                                    size="sm"
                                    class="h-8 w-8 p-0"
                                    title="Editar Escola"
                                    @click="$emit('edit', escola)"
                                >
                                    <Edit2 class="h-3.5 w-3.5 text-slate-600 dark:text-slate-300" />
                                </BaseButton>

                                <BaseButton
                                    variant="outline"
                                    size="sm"
                                    class="h-8 w-8 p-0 text-red-600 hover:bg-red-50 hover:text-red-700 dark:hover:bg-red-950/40"
                                    title="Remover Escola"
                                    @click="$emit('delete', escola)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </BaseButton>
                            </div>
                            <span v-else class="text-[11px] font-medium text-slate-400">
                                Somente leitura
                            </span>
                        </td>
                    </tr>

                    <tr v-if="escolas.data.length === 0">
                        <td colspan="7" class="py-8 text-center text-slate-400">
                            Nenhuma escola encontrada com os filtros informados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <div v-if="escolas.links && escolas.links.length > 3" class="flex items-center justify-between border-t border-slate-100 px-4 py-3 dark:border-slate-800">
            <span class="text-xs text-slate-500">
                Mostrando {{ escolas.from || 0 }} até {{ escolas.to || 0 }} de {{ escolas.total }} escolas
            </span>
            <div class="flex items-center gap-1">
                <Link
                    v-for="(link, idx) in escolas.links"
                    :key="idx"
                    :href="link.url || '#'"
                    class="rounded px-2.5 py-1 text-xs transition"
                    :class="[
                        link.active
                            ? 'bg-[#0F2942] font-bold text-white'
                            : link.url
                            ? 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                            : 'text-slate-300 pointer-events-none dark:text-slate-600'
                    ]"
                    v-html="link.label"
                />
            </div>
        </div>
    </div>
</template>
