<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import ResponsibleController from '@/actions/App/Http/Controllers/ResponsibleController';
import ConfirmActionDialog from '@/components/ConfirmActionDialog.vue';
import Heading from '@/components/Heading.vue';
import ResponsibleFormDialog from '@/components/inventory/ResponsibleFormDialog.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/responsibles';
import type { OptionItem, Responsible } from '@/types';

const { can } = usePermissions();

defineProps<{
    responsibles: Responsible[];
    branches: OptionItem[];
    areas: OptionItem[];
}>();

const formOpen = ref(false);
const editingResponsible = ref<Responsible | null>(null);

function deactivationMessage(responsible: Responsible): string {
    const message = `${responsible.name} dejará de aparecer en altas y traslados.`;

    return responsible.assets_count
        ? `${message} Todavía tiene ${responsible.assets_count} activo(s) a su cargo: conviene reasignarlos antes.`
        : message;
}

function openCreate(): void {
    editingResponsible.value = null;
    formOpen.value = true;
}

function openEdit(responsible: Responsible): void {
    editingResponsible.value = responsible;
    formOpen.value = true;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Responsables', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Responsables" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Responsables"
                description="Personas que custodian los activos"
            />
            <Button v-if="can('manage-catalogs')" size="sm" @click="openCreate"
                >Nuevo responsable</Button
            >
        </div>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th>Nombre</th>
                    <th>Contacto</th>
                    <th>Sucursal</th>
                    <th>Área</th>
                    <th>Activos</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="responsible in responsibles"
                    :key="responsible.id"
                    class="border-t"
                >
                    <td>
                        <Link
                            :href="show(responsible.id)"
                            class="font-medium underline-offset-4 hover:underline"
                            >{{ responsible.name }}</Link
                        >
                    </td>
                    <td class="text-muted-foreground">
                        {{ responsible.email ?? responsible.phone ?? '—' }}
                    </td>
                    <td>{{ responsible.branch?.name ?? '—' }}</td>
                    <td>{{ responsible.area?.name ?? '—' }}</td>
                    <td>{{ responsible.assets_count }}</td>
                    <td>
                        <Badge
                            :variant="
                                responsible.is_active ? 'secondary' : 'outline'
                            "
                            class="px-1.5 py-0 text-[10px]"
                        >
                            {{ responsible.is_active ? 'Activo' : 'Inactivo' }}
                        </Badge>
                    </td>
                    <td>
                        <div class="flex justify-end gap-1">
                            <Button
                                variant="outline"
                                size="sm"
                                class="h-7 px-2 text-xs"
                                v-if="can('manage-catalogs')"
                                @click="openEdit(responsible)"
                            >
                                Editar
                            </Button>
                            <ConfirmActionDialog
                                v-if="
                                    responsible.is_active &&
                                    can('manage-catalogs')
                                "
                                title="Desactivar responsable"
                                :description="deactivationMessage(responsible)"
                                confirm-label="Desactivar"
                                :form="
                                    ResponsibleController.destroy.form(
                                        responsible.id,
                                    )
                                "
                            />
                        </div>
                    </td>
                </tr>
                <tr v-if="responsibles.length === 0">
                    <td
                        colspan="7"
                        class="py-4 text-center text-muted-foreground"
                    >
                        No hay responsables registrados.
                    </td>
                </tr>
            </tbody>
        </InventoryTable>

        <ResponsibleFormDialog
            v-model:open="formOpen"
            :responsible="editingResponsible"
            :branches="branches"
            :areas="areas"
        />
    </div>
</template>
