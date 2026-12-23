<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import AssetFormDialog from '@/components/inventory/AssetFormDialog.vue';
import AssetImportDialog from '@/components/inventory/AssetImportDialog.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermissions } from '@/composables/usePermissions';
import { statusBadgeClass, statusLabels } from '@/lib/inventory';
import { dashboard } from '@/routes';
import { exportMethod, index, labels, show } from '@/routes/assets';
import type {
    Asset,
    AssetFormOptions,
    OptionItem,
    Paginated,
    StatusOption,
} from '@/types';

const props = defineProps<{
    assets: Paginated<Asset>;
    filters: {
        search?: string;
        branch_id?: string;
        area_id?: string;
        responsible_id?: string;
        category_id?: string;
        status?: string;
    };
    branches: OptionItem[];
    areas: OptionItem[];
    responsibles: OptionItem[];
    categories: OptionItem[];
    statuses: StatusOption[];
    formOptions: AssetFormOptions;
}>();

const form = reactive({
    search: props.filters.search ?? '',
    branch_id: props.filters.branch_id ?? '',
    area_id: props.filters.area_id ?? '',
    responsible_id: props.filters.responsible_id ?? '',
    category_id: props.filters.category_id ?? '',
    status: props.filters.status ?? '',
});

const { can } = usePermissions();

const areaOptions = computed(() =>
    props.areas.filter(
        (area) => !form.branch_id || area.branch_id === Number(form.branch_id),
    ),
);

watch(
    () => form.branch_id,
    () => {
        if (
            !areaOptions.value.some((area) => String(area.id) === form.area_id)
        ) {
            form.area_id = '';
        }
    },
);

const formOpen = ref(false);
const importOpen = ref(false);
const editingAsset = ref<Asset | null>(null);

function applyFilters(): void {
    router.get(index.url(), form, { preserveState: true, replace: true });
}

function clearFilters(): void {
    Object.assign(form, {
        search: '',
        branch_id: '',
        area_id: '',
        responsible_id: '',
        category_id: '',
        status: '',
    });
    applyFilters();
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
                    <a :href="exportMethod.url({ query: form })"
                        >Exportar Excel</a
                    >
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <a :href="labels.url({ query: form })" target="_blank"
                        >Etiquetas QR</a
                    >
                </Button>
                <Button
                    v-if="can('manage-assets')"
                    variant="outline"
                    size="sm"
                    @click="importOpen = true"
                >
                    Importar Excel
                </Button>
                <Button
                    v-if="can('manage-assets')"
                    size="sm"
                    @click="openCreate"
                    >Nuevo activo</Button
                >
            </div>
        </div>

        <form
            class="grid gap-2 md:grid-cols-3 xl:grid-cols-6"
            @submit.prevent="applyFilters"
        >
            <Input
                v-model="form.search"
                class="h-8 text-xs"
                placeholder="Código, nombre, serie, marca o modelo"
            />
            <NativeSelect
                class="h-8 text-xs"
                :value="form.branch_id"
                @change="
                    form.branch_id = ($event.target as HTMLSelectElement).value
                "
            >
                <option value="">Todas las sucursales</option>
                <option
                    v-for="branch in branches"
                    :key="branch.id"
                    :value="String(branch.id)"
                >
                    {{ branch.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                class="h-8 text-xs"
                :value="form.area_id"
                @change="
                    form.area_id = ($event.target as HTMLSelectElement).value
                "
            >
                <option value="">Todas las áreas</option>
                <option
                    v-for="area in areaOptions"
                    :key="area.id"
                    :value="String(area.id)"
                >
                    {{ area.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                class="h-8 text-xs"
                :value="form.responsible_id"
                @change="
                    form.responsible_id = (
                        $event.target as HTMLSelectElement
                    ).value
                "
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
            <NativeSelect
                class="h-8 text-xs"
                :value="form.category_id"
                @change="
                    form.category_id = (
                        $event.target as HTMLSelectElement
                    ).value
                "
            >
                <option value="">Todas las categorías</option>
                <option
                    v-for="category in categories"
                    :key="category.id"
                    :value="String(category.id)"
                >
                    {{ category.name }}
                </option>
            </NativeSelect>
            <div class="flex gap-2 md:col-span-3 xl:col-span-1">
                <NativeSelect
                    class="h-8 text-xs"
                    :value="form.status"
                    @change="
                        form.status = ($event.target as HTMLSelectElement).value
                    "
                >
                    <option value="">Todos los estados</option>
                    <option
                        v-for="status in statuses"
                        :key="status.value"
                        :value="status.value"
                    >
                        {{ status.label }}
                    </option>
                </NativeSelect>
            </div>
            <div class="flex gap-2 md:col-span-3 xl:col-span-6">
                <Button type="submit" size="sm" class="h-8">Filtrar</Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="h-8"
                    @click="clearFilters"
                >
                    Limpiar
                </Button>
            </div>
        </form>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th></th>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Ubicación</th>
                    <th>Responsable</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="asset in assets.data"
                    :key="asset.id"
                    class="border-t"
                >
                    <td class="w-10">
                        <img
                            v-if="asset.cover_image"
                            :src="asset.cover_image.url"
                            :alt="asset.name"
                            class="size-8 rounded border object-cover"
                        />
                        <div v-else class="size-8 rounded border bg-muted" />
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
                    <td>{{ asset.category?.name ?? '—' }}</td>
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
                                v-if="can('manage-assets')"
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
                    <td
                        colspan="8"
                        class="py-4 text-center text-muted-foreground"
                    >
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
