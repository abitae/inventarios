<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import BarChart from '@/components/inventory/BarChart.vue';
import DonutChart from '@/components/inventory/DonutChart.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { movementLabels, statusChartColor } from '@/lib/inventory';
import { dashboard } from '@/routes';
import { show } from '@/routes/assets';
import type { AssetMovement, AssetMovementTypeValue, Branch, StatusOption } from '@/types';

const props = defineProps<{
    assetTotal: number;
    statusTotals: (StatusOption & { total: number })[];
    movementTotals: {
        value: AssetMovementTypeValue;
        label: string;
        total: number;
    }[];
    branchTotals: (Pick<Branch, 'id' | 'name' | 'code'> & { assets_count: number })[];
    recentMovements: AssetMovement[];
}>();

const statusSegments = computed(() =>
    props.statusTotals.map((status) => ({
        label: status.label,
        value: status.total,
        color: statusChartColor(status.value),
    })),
);

const branchBars = computed(() =>
    props.branchTotals.map((branch, index) => ({
        label: branch.name,
        value: branch.assets_count,
        color: `var(--chart-${(index % 5) + 1})`,
    })),
);

const movementBars = computed(() =>
    props.movementTotals.map((movement, index) => ({
        label: movement.label,
        value: movement.total,
        color: `var(--chart-${(index % 5) + 1})`,
    })),
);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-3 p-3">
        <Heading
            variant="small"
            title="Dashboard"
            description="Resumen del inventario de activos"
        />

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <Card class="gap-2 py-3">
                <CardHeader class="px-4">
                    <CardTitle class="text-xs font-medium text-muted-foreground">
                        Total de activos
                    </CardTitle>
                </CardHeader>
                <CardContent class="px-4 text-2xl font-semibold">{{ assetTotal }}</CardContent>
            </Card>
            <Card v-for="status in statusTotals" :key="status.value" class="gap-2 py-3">
                <CardHeader class="px-4">
                    <CardTitle class="text-xs font-medium text-muted-foreground">
                        {{ status.label }}
                    </CardTitle>
                </CardHeader>
                <CardContent class="px-4 text-2xl font-semibold">{{ status.total }}</CardContent>
            </Card>
        </div>

        <div class="grid gap-3 lg:grid-cols-2">
            <Card class="gap-3 py-4">
                <CardHeader class="px-4">
                    <CardTitle class="text-sm">Activos por estado</CardTitle>
                </CardHeader>
                <CardContent class="px-4">
                    <DonutChart :segments="statusSegments" total-label="Activos" />
                </CardContent>
            </Card>

            <Card class="gap-3 py-4">
                <CardHeader class="px-4">
                    <CardTitle class="text-sm">Activos por sucursal</CardTitle>
                </CardHeader>
                <CardContent class="px-4">
                    <BarChart :bars="branchBars" />
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-3 lg:grid-cols-2">
            <Card class="gap-3 py-4">
                <CardHeader class="px-4">
                    <CardTitle class="text-sm">Movimientos por tipo</CardTitle>
                </CardHeader>
                <CardContent class="px-4">
                    <BarChart :bars="movementBars" />
                </CardContent>
            </Card>

            <Card class="gap-3 py-4">
                <CardHeader class="px-4">
                    <CardTitle class="text-sm">Últimos movimientos</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2 px-4">
                    <div v-for="movement in recentMovements" :key="movement.id" class="text-xs">
                        <Link
                            v-if="movement.asset"
                            :href="show(movement.asset.id)"
                            class="font-medium underline-offset-4 hover:underline"
                        >
                            {{ movement.asset.code }} · {{ movement.asset.name }}
                        </Link>
                        <p class="text-muted-foreground">
                            {{ movementLabels[movement.type] }} · {{ movement.user?.name }}
                        </p>
                    </div>
                    <p v-if="recentMovements.length === 0" class="text-xs text-muted-foreground">
                        Aún no hay movimientos.
                    </p>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
