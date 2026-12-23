<script setup lang="ts">
import { computed } from 'vue';

type Segment = {
    label: string;
    value: number;
    color: string;
};

const props = defineProps<{
    segments: Segment[];
    totalLabel?: string;
}>();

const total = computed(() =>
    props.segments.reduce((sum, segment) => sum + segment.value, 0),
);

const radius = 42;
const circumference = 2 * Math.PI * radius;

const arcs = computed(() => {
    let offset = 0;

    return props.segments
        .filter((segment) => segment.value > 0)
        .map((segment) => {
            const length =
                total.value === 0
                    ? 0
                    : (segment.value / total.value) * circumference;
            const arc = {
                ...segment,
                dasharray: `${length} ${circumference - length}`,
                dashoffset: -offset,
            };

            offset += length;

            return arc;
        });
});
</script>

<template>
    <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-center">
        <svg
            viewBox="0 0 120 120"
            class="size-36 shrink-0"
            role="img"
            :aria-label="totalLabel ?? 'Gráfico de distribución'"
        >
            <circle
                cx="60"
                cy="60"
                :r="radius"
                fill="none"
                class="stroke-muted"
                stroke-width="14"
            />
            <circle
                v-for="arc in arcs"
                :key="arc.label"
                cx="60"
                cy="60"
                :r="radius"
                fill="none"
                :stroke="arc.color"
                stroke-width="14"
                stroke-linecap="butt"
                :stroke-dasharray="arc.dasharray"
                :stroke-dashoffset="arc.dashoffset"
                transform="rotate(-90 60 60)"
            />
            <text
                x="60"
                y="56"
                text-anchor="middle"
                class="fill-foreground text-[18px] font-semibold"
            >
                {{ total }}
            </text>
            <text
                x="60"
                y="72"
                text-anchor="middle"
                class="fill-muted-foreground text-[9px]"
            >
                {{ totalLabel ?? 'Total' }}
            </text>
        </svg>

        <ul class="grid w-full gap-1.5 text-xs">
            <li
                v-for="segment in segments"
                :key="segment.label"
                class="flex items-center justify-between gap-3"
            >
                <span class="flex items-center gap-2">
                    <span
                        class="size-2.5 rounded-full"
                        :style="{ backgroundColor: segment.color }"
                    />
                    {{ segment.label }}
                </span>
                <span class="font-medium">{{ segment.value }}</span>
            </li>
        </ul>
    </div>
</template>
