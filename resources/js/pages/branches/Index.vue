<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BranchController from '@/actions/App/Http/Controllers/BranchController';
import ConfirmActionDialog from '@/components/ConfirmActionDialog.vue';
import Heading from '@/components/Heading.vue';
import BranchAreasDialog from '@/components/inventory/BranchAreasDialog.vue';
import BranchFormDialog from '@/components/inventory/BranchFormDialog.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard } from '@/routes';
import { index } from '@/routes/branches';
import type { Branch } from '@/types';

const { can } = usePermissions();

const props = defineProps<{
    branches: Branch[];
}>();

const formOpen = ref(false);
const editingBranch = ref<Branch | null>(null);
const areasOpen = ref(false);
const managingBranchId = ref<number | null>(null);

const managingBranch = computed(
    () =>
        props.branches.find((branch) => branch.id === managingBranchId.value) ??
        null,
);

function openCreate(): void {
    editingBranch.value = null;
    formOpen.value = true;
}

function openEdit(branch: Branch): void {
    editingBranch.value = branch;
    formOpen.value = true;
}

function openAreas(branch: Branch): void {
    managingBranchId.value = branch.id;
    areasOpen.value = true;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Sucursales', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Sucursales" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Sucursales"
                description="Catálogo de sedes y sus áreas"
            />
            <Button v-if="can('manage-catalogs')" size="sm" @click="openCreate"
                >Nueva sucursal</Button
            >
        </div>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Áreas</th>
                    <th>Activos</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="branch in branches"
                    :key="branch.id"
                    class="border-t"
                >
                    <td>{{ branch.code }}</td>
                    <td>{{ branch.name }}</td>
                    <td>{{ branch.areas_count }}</td>
                    <td>{{ branch.assets_count }}</td>
                    <td>
                        <Badge
                            :variant="
                                branch.is_active ? 'secondary' : 'outline'
                            "
                            class="px-1.5 py-0 text-[10px]"
                        >
                            {{ branch.is_active ? 'Activa' : 'Inactiva' }}
                        </Badge>
                    </td>
                    <td>
                        <div class="flex justify-end gap-1">
                            <Button
                                variant="outline"
                                size="sm"
                                class="h-7 px-2 text-xs"
                                @click="openAreas(branch)"
                            >
                                Áreas
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                class="h-7 px-2 text-xs"
                                v-if="can('manage-catalogs')"
                                @click="openEdit(branch)"
                            >
                                Editar
                            </Button>
                            <ConfirmActionDialog
                                v-if="
                                    branch.is_active && can('manage-catalogs')
                                "
                                title="Desactivar sucursal"
                                :description="`La sucursal ${branch.name} dejará de estar disponible para altas y traslados.`"
                                confirm-label="Desactivar"
                                :form="BranchController.destroy.form(branch.id)"
                            />
                        </div>
                    </td>
                </tr>
                <tr v-if="branches.length === 0">
                    <td
                        colspan="6"
                        class="py-4 text-center text-muted-foreground"
                    >
                        No hay sucursales registradas.
                    </td>
                </tr>
            </tbody>
        </InventoryTable>

        <BranchFormDialog v-model:open="formOpen" :branch="editingBranch" />
        <BranchAreasDialog v-model:open="areasOpen" :branch="managingBranch" />
    </div>
</template>
