<script setup lang="ts">
withDefaults(
    defineProps<{
        size?: 'sm' | 'md' | 'lg' | 'xl';
        customClass?: string;
    }>(),
    {
        size: 'md',
        customClass: '',
    }
);
</script>

<template>
    <img
        src="/logo-gtem.png"
        alt="GTEM - Gestão do Transporte Escolar Municipal"
        class="object-contain select-none transition-transform hover:scale-105"
        :class="[
            size === 'sm' ? 'h-8 w-8' : '',
            size === 'md' ? 'h-10 w-10' : '',
            size === 'lg' ? 'h-16 w-16' : '',
            size === 'xl' ? 'h-24 w-24' : '',
            customClass,
        ]"
    />
</template>
