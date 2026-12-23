<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AssetImageController from '@/actions/App/Http/Controllers/AssetImageController';
import InventoryCountItemController from '@/actions/App/Http/Controllers/InventoryCountItemController';
import ConfirmActionDialog from '@/components/ConfirmActionDialog.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import AssetFormDialog from '@/components/inventory/AssetFormDialog.vue';
import AssetStatusDialog from '@/components/inventory/AssetStatusDialog.vue';
import AssetTransferDialog from '@/components/inventory/AssetTransferDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import {
    formatDate,
    formatDateTime,
    formatMoney,
    movementLabels,
    statusBadgeClass,
    statusLabels,
} from '@/lib/inventory';
import { dashboard } from '@/routes';
import { index, labels } from '@/routes/assets';
import type { Asset, InventoryCount, OptionItem, StatusOption } from '@/types';

const props = defineProps<{
    asset: Asset;
    branches: OptionItem[];
    areas: OptionItem[];
    responsibles: OptionItem[];
    categories: OptionItem[];
    statuses: StatusOption[];
    openCounts: InventoryCount[];
}>();

const { can } = usePermissions();

const editOpen = ref(false);
const transferOpen = ref(false);
const statusOpen = ref(false);

const remainingImageSlots = computed(() =>
    Math.max(0, 8 - (props.asset.images?.length ?? 0)),
);

function imageError(
    errors: Partial<Record<string, string>>,
): string | undefined {
    return errors.images ?? errors['images.0'];
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Activos', href: index() },
            { title: 'Detalle', href: index() },
        ],
    },
});
</script>

<template>
    <Head :title="asset.code" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                variant="small"
                :title="asset.name"
                :description="asset.code"
            />
            <div class="flex flex-wrap items-center gap-2">
                <Badge :class="statusBadgeClass(asset.status)">
                    {{ statusLabels[asset.status] }}
                </Badge>
                <Button variant="outline" size="sm" as-child>
                    <a
                        :href="labels.url({ query: { asset: asset.id } })"
                        target="_blank"
                        >Etiqueta QR</a
                    >
                </Button>
                <Button
                    v-if="can('manage-assets')"
                    variant="outline"
                    size="sm"
                    @click="editOpen = true"
                >
                    Editar datos
                </Button>
                <Button
                    v-if="
                        asset.status !== 'dado_de_baja' && can('manage-assets')
                    "
                    variant="outline"
                    size="sm"
                    @click="transferOpen = true"
                >
                    Trasladar
                </Button>
                <Button
                    v-if="
                        asset.status !== 'dado_de_baja' && can('manage-assets')
                    "
                    size="sm"
                    @click="statusOpen = true"
                >
                    Cambiar estado
                </Button>
            </div>
        </div>

        <template
            v-if="asset.status !== 'dado_de_baja' && can('manage-assets')"
        >
            <Form
                v-for="count in openCounts"
                :key="count.id"
                v-bind="InventoryCountItemController.store.form(count.id)"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3 text-xs"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <input type="hidden" name="code" :value="asset.code" />
                <span>
                    Conteo abierto en {{ count.branch?.name
                    }}{{ count.area ? ` / ${count.area.name}` : '' }}
                </span>
                <Button size="sm" :disabled="processing">
                    Marcar como visto
                </Button>
            </Form>
        </template>

        <div class="rounded-md border p-3 text-xs">
            <dl class="grid gap-2 md:grid-cols-2">
                <div>
                    <dt class="text-muted-foreground">Sucursal</dt>
                    <dd>{{ asset.branch?.name }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Área</dt>
                    <dd>{{ asset.area?.name }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Responsable</dt>
                    <dd>{{ asset.responsible?.name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Marca / modelo</dt>
                    <dd>{{ asset.brand ?? '—' }} {{ asset.model ?? '' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Serie</dt>
                    <dd>{{ asset.serial_number ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Categoría</dt>
                    <dd>{{ asset.category?.name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Fecha de adquisición</dt>
                    <dd>{{ formatDate(asset.acquired_at) }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Costo de compra</dt>
                    <dd>{{ formatMoney(asset.purchase_cost) }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Proveedor / factura</dt>
                    <dd>
                        {{ asset.supplier ?? '—' }} /
                        {{ asset.invoice_number ?? '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Garantía hasta</dt>
                    <dd>{{ formatDate(asset.warranty_expires_at) }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Descripción</dt>
                    <dd>{{ asset.description ?? '—' }}</dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="text-muted-foreground">Notas</dt>
                    <dd>{{ asset.notes ?? '—' }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-md border p-3">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-medium">Imágenes</h3>
                <p class="text-xs text-muted-foreground">
                    {{ asset.images?.length ?? 0 }} / 8
                </p>
            </div>

            <div
                v-if="asset.images && asset.images.length > 0"
                class="mb-3 grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4"
            >
                <figure
                    v-for="image in asset.images"
                    :key="image.id"
                    class="overflow-hidden rounded-md border"
                >
                    <a :href="image.url" target="_blank" rel="noreferrer">
                        <img
                            :src="image.url"
                            :alt="image.original_name"
                            class="aspect-square w-full object-cover"
                        />
                    </a>
                    <figcaption
                        class="flex items-center justify-between gap-1 p-1.5"
                    >
                        <span
                            class="truncate text-[10px] text-muted-foreground"
                        >
                            {{ image.original_name }}
                        </span>
                        <ConfirmActionDialog
                            v-if="can('manage-assets')"
                            title="Eliminar imagen"
                            :description="`Se eliminará ${image.original_name} de este activo.`"
                            confirm-label="Eliminar"
                            :form="
                                AssetImageController.destroy.form([
                                    asset.id,
                                    image.id,
                                ])
                            "
                        />
                    </figcaption>
                </figure>
            </div>
            <p v-else class="mb-3 text-xs text-muted-foreground">
                Este activo aún no tiene imágenes.
            </p>

            <Form
                v-if="remainingImageSlots > 0 && can('manage-assets')"
                v-bind="AssetImageController.store.form(asset.id)"
                class="grid gap-2"
                :options="{ preserveScroll: true }"
                reset-on-success
                v-slot="{ errors, processing }"
            >
                <input
                    id="asset-show-images"
                    type="file"
                    name="images[]"
                    multiple
                    required
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-sm file:mr-2 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground"
                />
                <InputError :message="imageError(errors)" />
                <div>
                    <Button size="sm" :disabled="processing"
                        >Subir imágenes</Button
                    >
                </div>
            </Form>
        </div>

        <div class="rounded-md border p-3">
            <h3 class="mb-2 text-sm font-medium">Historial</h3>
            <ol class="space-y-2">
                <li
                    v-for="movement in asset.movements"
                    :key="movement.id"
                    class="border-l-2 pl-3 text-xs"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{
                            movementLabels[movement.type]
                        }}</span>
                        <span class="text-muted-foreground">
                            {{ formatDateTime(movement.created_at) }}
                        </span>
                    </div>
                    <p class="text-muted-foreground">
                        {{ movement.user?.name }}
                    </p>
                    <p>
                        {{ movement.from_branch?.name ?? '—' }} /
                        {{ movement.from_area?.name ?? '—' }}
                        →
                        {{ movement.to_branch?.name ?? '—' }} /
                        {{ movement.to_area?.name ?? '—' }}
                    </p>
                    <p>
                        {{ movement.from_responsible?.name ?? '—' }} →
                        {{ movement.to_responsible?.name ?? '—' }}
                    </p>
                    <p v-if="movement.notes">{{ movement.notes }}</p>
                </li>
            </ol>
        </div>

        <AssetFormDialog
            v-model:open="editOpen"
            :asset="asset"
            :options="{
                branches,
                areas,
                responsibles,
                categories,
                statuses,
            }"
        />
        <AssetTransferDialog
            v-model:open="transferOpen"
            :asset="asset"
            :branches="branches"
            :areas="areas"
            :responsibles="responsibles"
        />
        <AssetStatusDialog
            v-model:open="statusOpen"
            :asset="asset"
            :responsibles="responsibles"
            :statuses="statuses"
        />
    </div>
</template>
