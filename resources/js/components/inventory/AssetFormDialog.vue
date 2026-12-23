<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AssetController from '@/actions/App/Http/Controllers/AssetController';
import InputError from '@/components/InputError.vue';
import AssetImagesField from '@/components/inventory/AssetImagesField.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Asset, AssetFormOptions } from '@/types';

const props = defineProps<{
    open: boolean;
    asset?: Asset | null;
    options: AssetFormOptions;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isEditing = computed(() => props.asset != null);
const branchId = ref('');

const formBinding = computed(() =>
    props.asset
        ? AssetController.update.form(props.asset.id)
        : AssetController.store.form(),
);

const filteredAreas = computed(() =>
    props.options.areas.filter(
        (area) => !branchId.value || area.branch_id === Number(branchId.value),
    ),
);

const initialStatuses = computed(() =>
    props.options.statuses.filter((status) => status.value !== 'dado_de_baja'),
);

/** Keep the current category selectable when it is inactive. */
const categoryOptions = computed(() => {
    const current = props.asset?.category;
    const { categories } = props.options;

    return !current || categories.some((item) => item.id === current.id)
        ? categories
        : [...categories, current];
});

const remainingImageSlots = computed(() =>
    Math.max(0, 8 - (props.asset?.images?.length ?? 0)),
);

function imageError(
    errors: Partial<Record<string, string>>,
): string | undefined {
    return errors.images ?? errors['images.0'];
}

watch(
    () => [props.open, props.asset?.id] as const,
    ([open]) => {
        if (open) {
            branchId.value = props.asset?.branch_id
                ? String(props.asset.branch_id)
                : '';
        }
    },
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogScrollContent class="sm:max-w-2xl">
            <Form
                :key="asset?.id ?? 'create'"
                v-bind="formBinding"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                :reset-on-success="!isEditing"
                v-slot="{ errors, processing }"
                @success="emit('update:open', false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Editar activo' : 'Nuevo activo' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? `${asset?.code} · ${asset?.name}`
                                : 'El código se genera automáticamente al guardar'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-1.5">
                    <Label for="asset-name">Nombre</Label>
                    <Input
                        id="asset-name"
                        name="name"
                        :default-value="asset?.name ?? ''"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="asset-brand">Marca</Label>
                        <Input
                            id="asset-brand"
                            name="brand"
                            :default-value="asset?.brand ?? ''"
                        />
                        <InputError :message="errors.brand" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="asset-model">Modelo</Label>
                        <Input
                            id="asset-model"
                            name="model"
                            :default-value="asset?.model ?? ''"
                        />
                        <InputError :message="errors.model" />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="asset-serial">Número de serie</Label>
                    <Input
                        id="asset-serial"
                        name="serial_number"
                        :default-value="asset?.serial_number ?? ''"
                    />
                    <InputError :message="errors.serial_number" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="asset-category-id">Categoría</Label>
                    <NativeSelect id="asset-category-id" name="category_id">
                        <option value="">Sin categoría</option>
                        <option
                            v-for="category in categoryOptions"
                            :key="category.id"
                            :value="category.id"
                            :selected="category.id === asset?.category_id"
                        >
                            {{ category.name }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.category_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="asset-description">Descripción</Label>
                    <textarea
                        id="asset-description"
                        name="description"
                        class="min-h-16 rounded-md border border-input px-3 py-2 text-sm"
                        :value="asset?.description ?? ''"
                    />
                    <InputError :message="errors.description" />
                </div>

                <template v-if="!isEditing">
                    <div class="grid gap-3 md:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="asset-branch-id">Sucursal</Label>
                            <NativeSelect
                                id="asset-branch-id"
                                name="branch_id"
                                required
                                @change="
                                    branchId = (
                                        $event.target as HTMLSelectElement
                                    ).value
                                "
                            >
                                <option value="">
                                    Seleccione una sucursal
                                </option>
                                <option
                                    v-for="branch in options.branches"
                                    :key="branch.id"
                                    :value="String(branch.id)"
                                >
                                    {{ branch.name }}
                                </option>
                            </NativeSelect>
                            <InputError :message="errors.branch_id" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="asset-area-id">Área</Label>
                            <NativeSelect
                                id="asset-area-id"
                                name="area_id"
                                required
                            >
                                <option value="">Seleccione un área</option>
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
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="asset-responsible-id"
                                >Responsable</Label
                            >
                            <NativeSelect
                                id="asset-responsible-id"
                                name="responsible_id"
                            >
                                <option value="">Sin responsable</option>
                                <option
                                    v-for="responsible in options.responsibles"
                                    :key="responsible.id"
                                    :value="responsible.id"
                                >
                                    {{ responsible.name }}
                                </option>
                            </NativeSelect>
                            <InputError :message="errors.responsible_id" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="asset-status">Estado</Label>
                            <NativeSelect
                                id="asset-status"
                                name="status"
                                required
                            >
                                <option
                                    v-for="status in initialStatuses"
                                    :key="status.value"
                                    :value="status.value"
                                >
                                    {{ status.label }}
                                </option>
                            </NativeSelect>
                            <InputError :message="errors.status" />
                        </div>
                    </div>
                </template>

                <div class="grid gap-1.5">
                    <Label for="asset-acquired-at">Fecha de adquisición</Label>
                    <Input
                        id="asset-acquired-at"
                        type="date"
                        name="acquired_at"
                        :default-value="
                            asset?.acquired_at
                                ? asset.acquired_at.slice(0, 10)
                                : ''
                        "
                    />
                    <InputError :message="errors.acquired_at" />
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="asset-purchase-cost"
                            >Costo de compra (S/)</Label
                        >
                        <Input
                            id="asset-purchase-cost"
                            name="purchase_cost"
                            type="number"
                            min="0"
                            step="0.01"
                            :default-value="asset?.purchase_cost ?? ''"
                        />
                        <InputError :message="errors.purchase_cost" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="asset-supplier">Proveedor</Label>
                        <Input
                            id="asset-supplier"
                            name="supplier"
                            :default-value="asset?.supplier ?? ''"
                        />
                        <InputError :message="errors.supplier" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="asset-invoice-number"
                            >Número de factura</Label
                        >
                        <Input
                            id="asset-invoice-number"
                            name="invoice_number"
                            :default-value="asset?.invoice_number ?? ''"
                        />
                        <InputError :message="errors.invoice_number" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="asset-warranty">Garantía hasta</Label>
                        <Input
                            id="asset-warranty"
                            name="warranty_expires_at"
                            type="date"
                            :default-value="
                                asset?.warranty_expires_at?.slice(0, 10) ?? ''
                            "
                        />
                        <InputError :message="errors.warranty_expires_at" />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="asset-notes">Notas</Label>
                    <textarea
                        id="asset-notes"
                        name="notes"
                        class="min-h-16 rounded-md border border-input px-3 py-2 text-sm"
                        :value="asset?.notes ?? ''"
                    />
                    <InputError :message="errors.notes" />
                </div>

                <AssetImagesField
                    :images="asset?.images"
                    :remaining="isEditing ? remainingImageSlots : 8"
                    :error="imageError(errors)"
                />

                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="secondary"
                            >Cancelar</Button
                        >
                    </DialogClose>
                    <Button :disabled="processing">Guardar</Button>
                </DialogFooter>
            </Form>
        </DialogScrollContent>
    </Dialog>
</template>
