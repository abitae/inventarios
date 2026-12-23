<script setup lang="ts">
import { computed } from 'vue';

type Bar = {
    label: string;
    value: number;
    color?: string;
};

const props = defineProps<{
    bars: Bar[];
}>();

const max = computed(() => Math.max(...props.bars.map((bar) => bar.value), 1));
</script>

<template>
    <div class="grid gap-2" role="img" aria-label="Gráfico de barras">
        <div v-for="bar in bars" :key="bar.label" class="grid gap-1">
            <div class="flex items-center justify-between text-xs">
                <span>{{ bar.label }}</span>
                <span class="font-medium">{{ bar.value }}</span>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full rounded-full"
                    :style="{
                        width: `${(bar.value / max) * 100}%`,
                        backgroundColor: bar.color ?? 'var(--chart-2)',
                    }"
                />
            </div>
        </div>
        <p v-if="bars.length === 0" class="text-xs text-muted-foreground">
            No hay datos para graficar.
        </p>
    </div>
</template>
