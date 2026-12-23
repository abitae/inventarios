<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import AssetFormDialog from '@/components/inventory/AssetFormDialog.vue';
import AssetImportDialog from '@/components/inventory/AssetImportDialog.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { statusBadgeClass, statusLabels } from '@/lib/inventory';
import { dashboard } from '@/routes';
import { exportMethod, index, show } from '@/routes/assets';
import type { Asset, AssetFormOptions, OptionItem, Paginated, StatusOption } from '@/types';

const props = defineProps<{
    assets: Paginated<Asset>;
    filters: {
        search?: string;
        branch_id?: string;
        area_id?: string;
        responsible_id?: string;
        status?: string;
    };
    branches: OptionItem[];
    areas: OptionItem[];
    responsibles: OptionItem[];
    statuses: StatusOption[];
    formOptions: AssetFormOptions;
}>();

const form = reactive({
    search: props.filters.search ?? '',
    branch_id: props.filters.branch_id ?? '',
    area_id: props.filters.area_id ?? '',
    responsible_id: props.filters.responsible_id ?? '',
    status: props.filters.status ?? '',
});

const formOpen = ref(false);
const importOpen = ref(false);
const editingAsset = ref<Asset | null>(null);

function applyFilters(): void {
    router.get(index.url(), form, { preserveState: true, replace: true });
}

function openCreate(): void {
    editingAsset.value = null;
    formOpen.value = true;
}

function openEdit(asset: Asset): void {
    editingAsset.value = asset;
    formOpen.value = true;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Activos', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Activos" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Activos"
                description="Inventario de equipos y su ubicación actual"
            />
            <div class="flex flex-wrap justify-end gap-2">
                <Button variant="outline" size="sm" as-child>
                    <a :href="exportMethod.url({ query: form })">Exportar Excel</a>
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    @click="importOpen = true"
                >
                    Importar Excel
                </Button>
                <Button size="sm" @click="openCreate">Nuevo activo</Button>
            </div>
        </div>

        <form class="grid gap-2 md:grid-cols-5" @submit.prevent="applyFilters">
            <Input
                v-model="form.search"
                class="h-8 text-xs"
                placeholder="Buscar por código o nombre"
            />
            <NativeSelect
                class="h-8 text-xs"
                :value="form.branch_id"
                @change="form.branch_id = ($event.target as HTMLSelectElement).value"
            >
                <option value="">Todas las sucursales</option>
                <option v-for="branch in branches" :key="branch.id" :value="String(branch.id)">
                    {{ branch.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                class="h-8 text-xs"
                :value="form.area_id"
                @change="form.area_id = ($event.target as HTMLSelectElement).value"
            >
                <option value="">Todas las áreas</option>
                <option v-for="area in areas" :key="area.id" :value="String(area.id)">
                    {{ area.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                class="h-8 text-xs"
                :value="form.responsible_id"
                @change="form.responsible_id = ($event.target as HTMLSelectElement).value"
            >
                <option value="">Todos los responsables</option>
                <option
                    v-for="responsible in responsibles"
                    :key="responsible.id"
                    :value="String(responsible.id)"
                >
                    {{ responsible.name }}
                </option>
            </NativeSelect>
            <div class="flex gap-2">
                <NativeSelect
                    class="h-8 text-xs"
                    :value="form.status"
                    @change="form.status = ($event.target as HTMLSelectElement).value"
                >
                    <option value="">Todos los estados</option>
                    <option v-for="status in statuses" :key="status.value" :value="status.value">
                        {{ status.label }}
                    </option>
                </NativeSelect>
                <Button type="submit" size="sm" class="h-8">Filtrar</Button>
            </div>
        </form>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th></th>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Ubicación</th>
                    <th>Responsable</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="asset in assets.data" :key="asset.id" class="border-t">
                    <td class="w-10">
                        <img
                            v-if="asset.cover_image"
                            :src="asset.cover_image.url"
                            :alt="asset.name"
                            class="size-8 rounded border object-cover"
                        />
                        <div
                            v-else
                            class="bg-muted size-8 rounded border"
                        />
                    </td>
                    <td>
                        <Link
                            :href="show(asset.id)"
                            class="font-medium underline-offset-4 hover:underline"
                        >
                            {{ asset.code }}
                        </Link>
                    </td>
                    <td>{{ asset.name }}</td>
                    <td>{{ asset.branch?.name }} / {{ asset.area?.name }}</td>
                    <td>{{ asset.responsible?.name ?? '—' }}</td>
                    <td>
                        <Badge
                            :class="statusBadgeClass(asset.status)"
                            class="px-1.5 py-0 text-[10px]"
                        >
                            {{ statusLabels[asset.status] }}
                        </Badge>
                    </td>
                    <td>
                        <div class="flex justify-end">
                            <Button
                                variant="outline"
                                size="sm"
                                class="h-7 px-2 text-xs"
                                @click="openEdit(asset)"
                            >
                                Editar
                            </Button>
                        </div>
                    </td>
                </tr>
                <tr v-if="assets.data.length === 0">
                    <td colspan="7" class="py-4 text-center text-muted-foreground">
                        No hay activos que coincidan con la búsqueda.
                    </td>
                </tr>
            </tbody>
        </InventoryTable>

        <PaginationLinks :links="assets.links" />

        <AssetFormDialog
            v-model:open="formOpen"
            :asset="editingAsset"
            :options="formOptions"
        />
        <AssetImportDialog v-model:open="importOpen" />
    </div>
</template>
