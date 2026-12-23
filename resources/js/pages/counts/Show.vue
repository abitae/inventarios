<script setup lang="ts">
import { Form, Head, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';
import InventoryCountController from '@/actions/App/Http/Controllers/InventoryCountController';
import InventoryCountItemController from '@/actions/App/Http/Controllers/InventoryCountItemController';
import ConfirmActionDialog from '@/components/ConfirmActionDialog.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { countResultLabels, formatDateTime } from '@/lib/inventory';
import { dashboard } from '@/routes';
import { show as showAsset } from '@/routes/assets';
import { index, show } from '@/routes/counts';
import type {
    InventoryCount,
    InventoryCountItem,
    InventoryCountResultValue,
    OptionItem,
    Paginated,
} from '@/types';

const props = defineProps<{
    count: InventoryCount;
    totals: Record<InventoryCountResultValue, number>;
    items: Paginated<InventoryCountItem>;
    result: InventoryCountResultValue | null;
    areas: OptionItem[];
}>();

const { can } = usePermissions();
const isOpen = computed(() => props.count.status === 'abierto');
const codeInput = ref<HTMLInputElement | null>(null);
const form = useForm({ code: '', area_id: '' });

const results: InventoryCountResultValue[] = [
    'pendiente',
    'encontrado',
    'fuera_de_lugar',
    'faltante',
];

/** Keep the area and return the focus to the code, ready for the next scan. */
function mark(): void {
    form.submit(InventoryCountItemController.store(props.count.id), {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            form.code = '';
            void nextTick(() => codeInput.value?.focus());
        },
    });
}

function needsTransfer(item: InventoryCountItem): boolean {
    return (
        !isOpen.value &&
        item.result === 'fuera_de_lugar' &&
        item.asset.status !== 'dado_de_baja' &&
        item.asset.area_id === item.expected_area_id
    );
}

onMounted(() => codeInput.value?.focus());

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Conteos', href: index() },
            { title: 'Detalle', href: index() },
        ],
    },
});
</script>

<template>
    <Head :title="`Conteo #${count.id}`" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                variant="small"
                :title="`Conteo #${count.id}`"
                :description="`${count.branch?.name} / ${count.area?.name ?? 'Todas las áreas'}`"
            />
            <div class="flex items-center gap-2">
                <Badge :variant="isOpen ? 'secondary' : 'outline'">
                    {{ isOpen ? 'Abierto' : 'Cerrado' }}
                </Badge>
                <ConfirmActionDialog
                    v-if="isOpen && can('close-counts')"
                    title="Cerrar conteo"
                    :description="`${totals.pendiente} activo(s) pendientes quedarán como faltantes. El conteo ya no se podrá modificar.`"
                    confirm-label="Cerrar conteo"
                    :form="InventoryCountController.close.form(count.id)"
                />
            </div>
        </div>

        <p class="text-xs text-muted-foreground">
            Abierto el {{ formatDateTime(count.created_at) }} por
            {{ count.opener?.name }}.
            <template v-if="count.closed_at">
                Cerrado el {{ formatDateTime(count.closed_at) }} por
                {{ count.closer?.name }}.
            </template>
            {{ count.notes }}
        </p>

        <form
            v-if="isOpen && can('manage-assets')"
            class="grid items-start gap-2 rounded-md border p-3 md:grid-cols-[1fr_1fr_auto]"
            @submit.prevent="mark"
        >
            <div v-if="count.area_id === null" class="grid gap-1.5">
                <Label for="mark-area-id">Área donde estás contando</Label>
                <NativeSelect
                    id="mark-area-id"
                    :value="form.area_id"
                    @change="
                        form.area_id = (
                            $event.target as HTMLSelectElement
                        ).value
                    "
                >
                    <option value="">Sin indicar</option>
                    <option
                        v-for="area in areas"
                        :key="area.id"
                        :value="String(area.id)"
                    >
                        {{ area.name }}
                    </option>
                </NativeSelect>
                <InputError :message="form.errors.area_id" />
            </div>
            <div class="grid gap-1.5">
                <Label for="mark-code">Código o lectura del QR</Label>
                <input
                    id="mark-code"
                    ref="codeInput"
                    v-model="form.code"
                    required
                    autocomplete="off"
                    placeholder="ACT-000001"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm"
                />
                <InputError :message="form.errors.code" />
            </div>
            <Button class="md:mt-5" :disabled="form.processing">Marcar</Button>
        </form>

        <nav class="flex flex-wrap gap-2" aria-label="Filtrar por resultado">
            <Button
                :variant="result === null ? 'default' : 'outline'"
                size="sm"
                as-child
            >
                <Link :href="show(count.id)">Todos</Link>
            </Button>
            <Button
                v-for="value in results"
                :key="value"
                :variant="result === value ? 'default' : 'outline'"
                size="sm"
                as-child
            >
                <Link :href="show(count.id, { query: { result: value } })">
                    {{ countResultLabels[value] }} ({{ totals[value] }})
                </Link>
            </Button>
        </nav>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th>Activo</th>
                    <th>Ubicación registrada</th>
                    <th>Encontrado en</th>
                    <th>Resultado</th>
                    <th>Marcado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in items.data" :key="item.id" class="border-t">
                    <td>
                        <Link
                            :href="showAsset(item.asset.id)"
                            class="font-medium underline-offset-4 hover:underline"
                        >
                            {{ item.asset.code }}
                        </Link>
                        {{ item.asset.name }}
                    </td>
                    <td>
                        {{ item.expected_branch?.name }} /
                        {{ item.expected_area?.name }}
                    </td>
                    <td>{{ item.found_area?.name ?? '—' }}</td>
                    <td>{{ countResultLabels[item.result] }}</td>
                    <td>
                        <template v-if="item.marked_at">
                            {{ formatDateTime(item.marked_at) }} ·
                            {{ item.marker?.name }}
                        </template>
                        <template v-else>—</template>
                    </td>
                    <td>
                        <div
                            v-if="can('manage-assets')"
                            class="flex justify-end"
                        >
                            <Form
                                v-if="isOpen && item.marked_at"
                                v-bind="
                                    InventoryCountItemController.destroy.form([
                                        count.id,
                                        item.id,
                                    ])
                                "
                                :options="{ preserveScroll: true }"
                                v-slot="{ processing }"
                            >
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="h-7 px-2 text-xs"
                                    :disabled="processing"
                                >
                                    Quitar marca
                                </Button>
                            </Form>
                            <ConfirmActionDialog
                                v-if="needsTransfer(item)"
                                title="Confirmar traslado"
                                :description="`${item.asset.code} pasará a ${count.branch?.name} / ${item.found_area?.name}. Quedará en su historial.`"
                                confirm-label="Trasladar"
                                :form="
                                    InventoryCountItemController.transfer.form([
                                        count.id,
                                        item.id,
                                    ])
                                "
                            />
                        </div>
                    </td>
                </tr>
                <tr v-if="items.data.length === 0">
                    <td
                        colspan="6"
                        class="py-4 text-center text-muted-foreground"
                    >
                        No hay activos en esta lista.
                    </td>
                </tr>
            </tbody>
        </InventoryTable>

        <PaginationLinks :links="items.links" />
    </div>
</template>
