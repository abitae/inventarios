<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { statusBadgeClass, statusLabels } from '@/lib/inventory';
import { dashboard } from '@/routes';
import { show as showAsset } from '@/routes/assets';
import { custodyDocument, index } from '@/routes/responsibles';
import type { Asset, Responsible } from '@/types';

const props = defineProps<{
    responsible: Responsible;
    assets: Asset[];
}>();

const selected = ref<number[]>(props.assets.map((asset) => asset.id));

function openDocument(type: 'entrega' | 'devolucion'): void {
    window.open(
        custodyDocument.url(props.responsible.id, {
            query: { type, assets: selected.value },
        }),
        '_blank',
    );
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Responsables', href: index() },
            { title: 'Detalle', href: index() },
        ],
    },
});
</script>

<template>
    <Head :title="responsible.name" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                variant="small"
                :title="responsible.name"
                :description="`${responsible.branch?.name ?? 'Sin sucursal'} / ${responsible.area?.name ?? 'Sin área'}`"
            />
            <div class="flex flex-wrap items-center gap-2">
                <Badge v-if="!responsible.is_active" variant="outline"
                    >Inactivo</Badge
                >
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="selected.length === 0"
                    @click="openDocument('devolucion')"
                >
                    Acta de devolución
                </Button>
                <Button
                    size="sm"
                    :disabled="selected.length === 0"
                    @click="openDocument('entrega')"
                >
                    Acta de entrega
                </Button>
            </div>
        </div>

        <p
            v-if="!responsible.is_active && assets.length > 0"
            class="rounded-md border p-3 text-xs"
        >
            Este responsable está inactivo y todavía tiene activos a su cargo.
        </p>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th></th>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Serie</th>
                    <th>Ubicación</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="asset in assets" :key="asset.id" class="border-t">
                    <td class="w-8">
                        <input
                            v-model="selected"
                            type="checkbox"
                            :value="asset.id"
                            :aria-label="`Incluir ${asset.code} en el acta`"
                        />
                    </td>
                    <td>
                        <Link
                            :href="showAsset(asset.id)"
                            class="font-medium underline-offset-4 hover:underline"
                        >
                            {{ asset.code }}
                        </Link>
                    </td>
                    <td>{{ asset.name }}</td>
                    <td>{{ asset.category?.name ?? '—' }}</td>
                    <td>{{ asset.serial_number ?? '—' }}</td>
                    <td>{{ asset.branch?.name }} / {{ asset.area?.name }}</td>
                    <td>
                        <Badge
                            :class="statusBadgeClass(asset.status)"
                            class="px-1.5 py-0 text-[10px]"
                        >
                            {{ statusLabels[asset.status] }}
                        </Badge>
                    </td>
                </tr>
                <tr v-if="assets.length === 0">
                    <td
                        colspan="7"
                        class="py-4 text-center text-muted-foreground"
                    >
                        No tiene activos a su cargo.
                    </td>
                </tr>
            </tbody>
        </InventoryTable>
    </div>
</template>
