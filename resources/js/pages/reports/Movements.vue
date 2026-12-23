<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Heading from '@/components/Heading.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime, movementLabels } from '@/lib/inventory';
import { dashboard } from '@/routes';
import { show } from '@/routes/assets';
import { movements as report } from '@/routes/reports';
import { exportMethod } from '@/routes/reports/movements';
import type {
    AssetMovement,
    AssetMovementTypeValue,
    OptionItem,
    Paginated,
} from '@/types';

const emptyFilters = {
    date_from: '',
    date_to: '',
    type: '',
    branch_id: '',
    responsible_id: '',
    user_id: '',
};

const props = defineProps<{
    movements: Paginated<AssetMovement>;
    filters: Partial<Record<string, string | null>>;
    types: { value: AssetMovementTypeValue; label: string }[];
    branches: OptionItem[];
    responsibles: OptionItem[];
    users: OptionItem[];
}>();

const form = reactive({
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
    type: props.filters.type ?? '',
    branch_id: props.filters.branch_id ?? '',
    responsible_id: props.filters.responsible_id ?? '',
    user_id: props.filters.user_id ?? '',
});

function applyFilters(): void {
    router.get(report.url(), form, { preserveState: true, replace: true });
}

function clearFilters(): void {
    Object.assign(form, emptyFilters);
    applyFilters();
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Movimientos', href: report() },
        ],
    },
});
</script>

<template>
    <Head title="Movimientos" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Movimientos"
                description="Altas, traslados, asignaciones, cambios de estado y bajas"
            />
            <Button variant="outline" size="sm" as-child>
                <a :href="exportMethod.url({ query: form })">Exportar Excel</a>
            </Button>
        </div>

        <form
            class="grid gap-2 md:grid-cols-3 xl:grid-cols-6"
            @submit.prevent="applyFilters"
        >
            <Input
                v-model="form.date_from"
                type="date"
                class="h-8 text-xs"
                aria-label="Desde"
            />
            <Input
                v-model="form.date_to"
                type="date"
                class="h-8 text-xs"
                aria-label="Hasta"
            />
            <NativeSelect
                class="h-8 text-xs"
                aria-label="Todos los tipos"
                :value="form.type"
                @change="form.type = ($event.target as HTMLSelectElement).value"
            >
                <option value="">Todos los tipos</option>
                <option
                    v-for="option in types"
                    :key="option.value"
                    :value="String(option.value)"
                >
                    {{ option.label }}
                </option>
            </NativeSelect>
            <NativeSelect
                class="h-8 text-xs"
                aria-label="Todas las sucursales"
                :value="form.branch_id"
                @change="
                    form.branch_id = ($event.target as HTMLSelectElement).value
                "
            >
                <option value="">Todas las sucursales</option>
                <option
                    v-for="option in branches"
                    :key="option.id"
                    :value="String(option.id)"
                >
                    {{ option.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                class="h-8 text-xs"
                aria-label="Todos los responsables"
                :value="form.responsible_id"
                @change="
                    form.responsible_id = (
                        $event.target as HTMLSelectElement
                    ).value
                "
            >
                <option value="">Todos los responsables</option>
                <option
                    v-for="option in responsibles"
                    :key="option.id"
                    :value="String(option.id)"
                >
                    {{ option.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                class="h-8 text-xs"
                aria-label="Todos los usuarios"
                :value="form.user_id"
                @change="
                    form.user_id = ($event.target as HTMLSelectElement).value
                "
            >
                <option value="">Todos los usuarios</option>
                <option
                    v-for="option in users"
                    :key="option.id"
                    :value="String(option.id)"
                >
                    {{ option.name }}
                </option>
            </NativeSelect>
            <div class="flex gap-2">
                <Button type="submit" size="sm" class="h-8">Filtrar</Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="h-8"
                    @click="clearFilters"
                    >Limpiar</Button
                >
            </div>
        </form>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Activo</th>
                    <th>Origen</th>
                    <th>Destino</th>
                    <th>Usuario</th>
                    <th>Notas</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="movement in movements.data"
                    :key="movement.id"
                    class="border-t"
                >
                    <td class="whitespace-nowrap">
                        {{ formatDateTime(movement.created_at) }}
                    </td>
                    <td>{{ movementLabels[movement.type] }}</td>
                    <td>
                        <Link
                            v-if="movement.asset"
                            :href="show(movement.asset.id)"
                            class="font-medium underline-offset-4 hover:underline"
                        >
                            {{ movement.asset.code }} ·
                            {{ movement.asset.name }}
                        </Link>
                    </td>
                    <td>
                        <template v-if="movement.from_branch">
                            {{ movement.from_branch.name }} /
                            {{ movement.from_area?.name }}
                            <p class="text-muted-foreground">
                                {{ movement.from_responsible?.name }}
                            </p>
                        </template>
                        <template v-else>—</template>
                    </td>
                    <td>
                        {{ movement.to_branch?.name }} /
                        {{ movement.to_area?.name }}
                        <p class="text-muted-foreground">
                            {{ movement.to_responsible?.name }}
                        </p>
                    </td>
                    <td>{{ movement.user?.name }}</td>
                    <td>{{ movement.notes }}</td>
                </tr>
                <tr v-if="movements.data.length === 0">
                    <td
                        colspan="7"
                        class="py-4 text-center text-muted-foreground"
                    >
                        No hay movimientos que coincidan con los filtros.
                    </td>
                </tr>
            </tbody>
        </InventoryTable>

        <PaginationLinks :links="movements.links" />
    </div>
</template>
