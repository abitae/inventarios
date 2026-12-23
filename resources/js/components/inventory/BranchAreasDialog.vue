<script setup lang="ts">
import { computed, ref } from 'vue';
import AreaController from '@/actions/App/Http/Controllers/AreaController';
import ConfirmActionDialog from '@/components/ConfirmActionDialog.vue';
import AreaFormDialog from '@/components/inventory/AreaFormDialog.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { Area, Branch } from '@/types';

const { can } = usePermissions();

const props = defineProps<{
    open: boolean;
    branch: Branch | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const formOpen = ref(false);
const editingArea = ref<Area | null>(null);

const areas = computed(() => props.branch?.areas ?? []);

function openCreate(): void {
    editingArea.value = null;
    formOpen.value = true;
}

function openEdit(area: Area): void {
    editingArea.value = area;
    formOpen.value = true;
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Áreas de {{ branch?.name }}</DialogTitle>
                <DialogDescription>
                    Configura las áreas de esta sucursal
                </DialogDescription>
            </DialogHeader>

            <div v-if="can('manage-catalogs')" class="flex justify-end">
                <Button
                    size="sm"
                    :disabled="branch == null"
                    @click="openCreate"
                >
                    Nueva área
                </Button>
            </div>

            <InventoryTable>
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Activos</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="area in areas" :key="area.id" class="border-t">
                        <td>{{ area.code }}</td>
                        <td>{{ area.name }}</td>
                        <td>{{ area.assets_count }}</td>
                        <td>
                            <Badge
                                :variant="
                                    area.is_active ? 'secondary' : 'outline'
                                "
                                class="px-1.5 py-0 text-[10px]"
                            >
                                {{ area.is_active ? 'Activa' : 'Inactiva' }}
                            </Badge>
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-7 px-2 text-xs"
                                    v-if="can('manage-catalogs')"
                                    @click="openEdit(area)"
                                >
                                    Editar
                                </Button>
                                <ConfirmActionDialog
                                    v-if="
                                        area.is_active && can('manage-catalogs')
                                    "
                                    title="Desactivar área"
                                    :description="`El área ${area.name} dejará de estar disponible para altas y traslados.`"
                                    confirm-label="Desactivar"
                                    :form="AreaController.destroy.form(area.id)"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="areas.length === 0">
                        <td
                            colspan="5"
                            class="py-4 text-center text-muted-foreground"
                        >
                            Esta sucursal no tiene áreas registradas.
                        </td>
                    </tr>
                </tbody>
            </InventoryTable>

            <AreaFormDialog
                v-if="branch"
                v-model:open="formOpen"
                :area="editingArea"
                :branch-id="branch.id"
                :branch-name="branch.name"
            />
        </DialogContent>
    </Dialog>
</template>
