<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InventoryCountController from '@/actions/App/Http/Controllers/InventoryCountController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { formatDateTime } from '@/lib/inventory';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/counts';
import type { InventoryCount, OptionItem, Paginated } from '@/types';

const props = defineProps<{
    counts: Paginated<InventoryCount>;
    branches: OptionItem[];
    areas: OptionItem[];
}>();

const { can } = usePermissions();
const formOpen = ref(false);
const branchId = ref('');

const filteredAreas = computed(() =>
    props.areas.filter((area) => area.branch_id === Number(branchId.value)),
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Conteos', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Conteos" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Conteos"
                description="Toma física de inventario por sucursal o área"
            />
            <Button
                v-if="can('manage-assets')"
                size="sm"
                @click="formOpen = true"
            >
                Nuevo conteo
            </Button>
        </div>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th>Conteo</th>
                    <th>Ubicación</th>
                    <th>Abierto</th>
                    <th>Esperados</th>
                    <th>Vistos</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="count in counts.data"
                    :key="count.id"
                    class="border-t"
                >
                    <td>
                        <Link
                            :href="show(count.id)"
                            class="font-medium underline-offset-4 hover:underline"
                        >
                            #{{ count.id }}
                        </Link>
                    </td>
                    <td>
                        {{ count.branch?.name }} /
                        {{ count.area?.name ?? 'Todas las áreas' }}
                    </td>
                    <td>
                        {{ formatDateTime(count.created_at) }} ·
                        {{ count.opener?.name }}
                    </td>
                    <td>{{ count.expected_count }}</td>
                    <td>{{ count.marked_count }}</td>
                    <td>
                        <Badge
                            :variant="
                                count.status === 'abierto'
                                    ? 'secondary'
                                    : 'outline'
                            "
                            class="px-1.5 py-0 text-[10px]"
                        >
                            {{
                                count.status === 'abierto'
                                    ? 'Abierto'
                                    : 'Cerrado'
                            }}
                        </Badge>
                    </td>
                </tr>
                <tr v-if="counts.data.length === 0">
                    <td
                        colspan="6"
                        class="py-4 text-center text-muted-foreground"
                    >
                        No hay conteos registrados.
                    </td>
                </tr>
            </tbody>
        </InventoryTable>

        <PaginationLinks :links="counts.links" />

        <Dialog v-model:open="formOpen">
            <DialogContent class="sm:max-w-md">
                <Form
                    v-bind="InventoryCountController.store.form()"
                    class="space-y-3"
                    v-slot="{ errors, processing }"
                >
                    <DialogHeader>
                        <DialogTitle>Nuevo conteo</DialogTitle>
                        <DialogDescription>
                            Se fijará la lista de activos registrados ahora en
                            esa ubicación
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-1.5">
                        <Label for="count-branch-id">Sucursal</Label>
                        <NativeSelect
                            id="count-branch-id"
                            name="branch_id"
                            required
                            @change="
                                branchId = ($event.target as HTMLSelectElement)
                                    .value
                            "
                        >
                            <option value="">Seleccione una sucursal</option>
                            <option
                                v-for="branch in branches"
                                :key="branch.id"
                                :value="branch.id"
                                :selected="String(branch.id) === branchId"
                            >
                                {{ branch.name }}
                            </option>
                        </NativeSelect>
                        <InputError :message="errors.branch_id" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="count-area-id">Área</Label>
                        <NativeSelect id="count-area-id" name="area_id">
                            <option value="">Todas las áreas</option>
                            <option
                                v-for="area in filteredAreas"
                                :key="area.id"
                                :value="area.id"
                            >
                                {{ area.name }}
                            </option>
                        </NativeSelect>
                        <InputError :message="errors.area_id" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="count-notes">Notas</Label>
                        <textarea
                            id="count-notes"
                            name="notes"
                            class="min-h-16 rounded-md border border-input px-3 py-2 text-sm"
                        />
                        <InputError :message="errors.notes" />
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="secondary"
                                >Cancelar</Button
                            >
                        </DialogClose>
                        <Button :disabled="processing">Abrir conteo</Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </div>
</template>
