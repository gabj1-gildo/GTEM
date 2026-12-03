<script setup lang="ts">
import BaseBadge from '@/Components/BaseBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import type { AuditLogItem } from '@/types/audit';
import {
    ArrowRight,
    Camera,
    Check,
    Clock,
    Code2,
    Copy,
    FileText,
    Globe,
    Layers,
    User,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    show: boolean;
    log: AuditLogItem | null;
}>();

defineEmits<{
    (e: 'close'): void;
}>();

const activeTab = ref<'diff' | 'raw'>('diff');
const copied = ref(false);

const allKeys = computed(() => {
    if (!props.log) return [];
    const keys = new Set<string>();
    if (props.log.snapshot_before) {
        Object.keys(props.log.snapshot_before).forEach((k) => keys.add(k));
    }
    if (props.log.snapshot_after) {
        Object.keys(props.log.snapshot_after).forEach((k) => keys.add(k));
    }
    // Remove chaves de sistema irrelevantes para foco visual do operador
    keys.delete('updated_at');
    keys.delete('created_at');
    return Array.from(keys);
});

const isFieldChanged = (key: string): boolean => {
    if (!props.log) return false;
    const before = props.log.snapshot_before?.[key];
    const after = props.log.snapshot_after?.[key];
    return JSON.stringify(before) !== JSON.stringify(after);
};

const formatValue = (val: any): string => {
    if (val === null || val === undefined) return '—';
    if (typeof val === 'boolean') return val ? 'Sim / Ativo' : 'Não / Inativo';
    if (typeof val === 'object') return JSON.stringify(val, null, 2);
    return String(val);
};

const copyJson = async () => {
    if (!props.log) return;
    try {
        const payload = {
            id: props.log.id,
            action: props.log.action,
            module: props.log.module,
            snapshot_before: props.log.snapshot_before,
            snapshot_after: props.log.snapshot_after,
        };
        await navigator.clipboard.writeText(JSON.stringify(payload, null, 2));
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch (err) {
        console.error('Falha ao copiar:', err);
    }
};
</script>

<template>
    <BaseModal
        :show="show"
        max-width="4xl"
        @close="$emit('close')"
    >
        <template #title>
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="inline-flex rounded-md bg-indigo-100 p-1.5 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                        <Camera class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">
                            Fotografia do Momento da Ação (Audit Snapshot)
                        </h3>
                        <p class="text-xs text-slate-500">
                            Registro de auditoria #{{ log?.id }} • Módulo {{ log?.module }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition"
                        :class="activeTab === 'diff' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                        @click="activeTab = 'diff'"
                    >
                        <Layers class="mr-1 inline-block h-3.5 w-3.5" />
                        Visão Comparativa
                    </button>
                    <button
                        type="button"
                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition"
                        :class="activeTab === 'raw' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                        @click="activeTab = 'raw'"
                    >
                        <Code2 class="mr-1 inline-block h-3.5 w-3.5" />
                        JSON Bruto
                    </button>
                </div>
            </div>
        </template>

        <div v-if="log" class="space-y-4">
            <!-- Metadados da Operação -->
            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 text-xs">
                    <div>
                        <span class="text-slate-400">Operador Responsável:</span>
                        <div class="flex items-center gap-1.5 font-bold text-slate-800 dark:text-slate-200 mt-0.5">
                            <User class="h-3.5 w-3.5 text-indigo-500" />
                            <span>{{ log.user_name }}</span>
                            <span v-if="log.user?.role" class="rounded bg-indigo-50 px-1 text-[10px] uppercase text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                {{ log.user.role }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="text-slate-400">Data e Hora Exata:</span>
                        <div class="flex items-center gap-1.5 font-mono font-medium text-slate-800 dark:text-slate-200 mt-0.5">
                            <Clock class="h-3.5 w-3.5 text-slate-400" />
                            <span>{{ new Date(log.created_at).toLocaleString('pt-BR') }}</span>
                        </div>
                    </div>

                    <div>
                        <span class="text-slate-400">Origem / IP:</span>
                        <div class="flex items-center gap-1.5 font-mono text-slate-800 dark:text-slate-200 mt-0.5">
                            <Globe class="h-3.5 w-3.5 text-slate-400" />
                            <span>{{ log.ip_address || '127.0.0.1' }}</span>
                        </div>
                    </div>

                    <div class="sm:col-span-3 border-t border-slate-200/60 pt-2 dark:border-slate-700/60">
                        <span class="text-slate-400">Descrição:</span>
                        <p class="font-medium text-slate-900 dark:text-slate-100 mt-0.5">
                            {{ log.description }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Aba 1: Diff Visual Comparativo (Antes vs Depois) -->
            <div v-if="activeTab === 'diff'" class="space-y-3">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-lg border border-rose-200 bg-rose-50/40 p-3 dark:border-rose-950 dark:bg-rose-950/20">
                        <div class="flex items-center justify-between text-xs font-bold text-rose-800 dark:text-rose-300">
                            <span>Estado Anterior (Snapshot Antes)</span>
                            <span v-if="!log.snapshot_before" class="text-[11px] font-normal italic text-slate-400">
                                Inexistente (Novo Cadastro)
                            </span>
                        </div>
                    </div>

                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-3 dark:border-emerald-950 dark:bg-emerald-950/20">
                        <div class="flex items-center justify-between text-xs font-bold text-emerald-800 dark:text-emerald-300">
                            <span>Fotografia Salva (Snapshot Depois)</span>
                            <span v-if="!log.snapshot_after" class="text-[11px] font-normal italic text-slate-400">
                                Registro Excluído
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Tabela Comparativa de Campos -->
                <div class="max-h-[380px] overflow-y-auto rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <table class="w-full text-left text-xs">
                        <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-800 font-bold uppercase text-slate-500">
                            <tr>
                                <th class="w-1/4 px-4 py-2.5">Propriedade</th>
                                <th class="w-3/8 px-4 py-2.5 text-rose-700 dark:text-rose-400">Antes</th>
                                <th class="w-3/8 px-4 py-2.5 text-emerald-700 dark:text-emerald-400">Depois da Ação</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-mono">
                            <tr
                                v-for="key in allKeys"
                                :key="key"
                                class="transition"
                                :class="isFieldChanged(key) ? 'bg-amber-50/50 dark:bg-amber-950/20' : 'hover:bg-slate-50 dark:hover:bg-slate-800/40'"
                            >
                                <td class="px-4 py-2 font-sans font-bold text-slate-700 dark:text-slate-300">
                                    <div class="flex items-center gap-1.5">
                                        <span v-if="isFieldChanged(key)" class="h-1.5 w-1.5 rounded-full bg-amber-500" title="Campo alterado nesta ação" />
                                        <span>{{ key }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-2 text-rose-800 dark:text-rose-300 break-all" :class="isFieldChanged(key) ? 'font-bold' : 'text-slate-500 dark:text-slate-400'">
                                    {{ formatValue(log.snapshot_before?.[key]) }}
                                </td>
                                <td class="px-4 py-2 text-emerald-800 dark:text-emerald-300 break-all" :class="isFieldChanged(key) ? 'font-bold bg-emerald-50/30 dark:bg-emerald-950/20' : 'text-slate-500 dark:text-slate-400'">
                                    {{ formatValue(log.snapshot_after?.[key]) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Aba 2: JSON Bruto Completo -->
            <div v-else class="space-y-3">
                <div class="flex justify-end">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                        @click="copyJson"
                    >
                        <component :is="copied ? Check : Copy" class="h-3.5 w-3.5" :class="{ 'text-emerald-600': copied }" />
                        <span>{{ copied ? 'JSON Copiado!' : 'Copiar JSON' }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <h5 class="text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">
                            Snapshot Before (JSON):
                        </h5>
                        <pre class="max-h-[300px] overflow-auto rounded-lg border border-slate-200 bg-slate-900 p-3 font-mono text-[11px] text-rose-300 dark:border-slate-800">{{ JSON.stringify(log.snapshot_before, null, 2) || '// Inexistente (Cadastro Inicial)' }}</pre>
                    </div>

                    <div>
                        <h5 class="text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">
                            Snapshot After (JSON):
                        </h5>
                        <pre class="max-h-[300px] overflow-auto rounded-lg border border-slate-200 bg-slate-900 p-3 font-mono text-[11px] text-emerald-300 dark:border-slate-800">{{ JSON.stringify(log.snapshot_after, null, 2) || '// Inexistente (Exclusão)' }}</pre>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex justify-end border-t border-slate-100 pt-3 dark:border-slate-800">
                <BaseButton
                    type="button"
                    variant="outline"
                    @click="$emit('close')"
                >
                    Fechar
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
