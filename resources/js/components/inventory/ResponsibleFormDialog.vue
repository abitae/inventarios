<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ResponsibleController from '@/actions/App/Http/Controllers/ResponsibleController';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { selectableOptions } from '@/lib/inventory';
import type { OptionItem, Responsible } from '@/types';

const props = defineProps<{
    open: boolean;
    responsible?: Responsible | null;
    branches: OptionItem[];
    areas: OptionItem[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isEditing = computed(() => props.responsible != null);
const branchId = ref('');

const formBinding = computed(() =>
    props.responsible
        ? ResponsibleController.update.form(props.responsible.id)
        : ResponsibleController.store.form(),
);

const branchOptions = computed(() =>
    selectableOptions(props.branches, props.responsible?.branch_id),
);

const filteredAreas = computed(() =>
    selectableOptions(props.areas, props.responsible?.area_id).filter(
        (area) => !branchId.value || area.branch_id === Number(branchId.value),
    ),
);

watch(
    () => [props.open, props.responsible?.id] as const,
    ([open]) => {
        if (open) {
            branchId.value = props.responsible?.branch_id
                ? String(props.responsible.branch_id)
                : '';
        }
    },
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="responsible?.id ?? 'create'"
                v-bind="formBinding"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                :reset-on-success="!isEditing"
                v-slot="{ errors, processing }"
                @success="emit('update:open', false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{
                            isEditing
                                ? 'Editar responsable'
                                : 'Nuevo responsable'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? responsible?.name
                                : 'Persona que puede custodiar activos'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <input
                    v-if="!isEditing"
                    type="hidden"
                    name="is_active"
                    value="1"
                />

                <div class="grid gap-1.5">
                    <Label for="responsible-name">Nombre</Label>
                    <Input
                        id="responsible-name"
                        name="name"
                        :default-value="responsible?.name ?? ''"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="responsible-email">Correo</Label>
                    <Input
                        id="responsible-email"
                        type="email"
                        name="email"
                        :default-value="responsible?.email ?? ''"
                    />
                    <InputError :message="errors.email" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="responsible-phone">Teléfono</Label>
                    <Input
                        id="responsible-phone"
                        name="phone"
                        :default-value="responsible?.phone ?? ''"
                    />
                    <InputError :message="errors.phone" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="responsible-branch-id">Sucursal</Label>
                    <NativeSelect
                        id="responsible-branch-id"
                        name="branch_id"
                        @change="
                            branchId = ($event.target as HTMLSelectElement)
                                .value
                        "
                    >
                        <option value="">Sin sucursal</option>
                        <option
                            v-for="branch in branchOptions"
                            :key="branch.id"
                            :value="String(branch.id)"
                            :selected="String(branch.id) === branchId"
                        >
                            {{ branch.name }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.branch_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="responsible-area-id">Área</Label>
                    <NativeSelect id="responsible-area-id" name="area_id">
                        <option value="">Sin área</option>
                        <option
                            v-for="area in filteredAreas"
                            :key="area.id"
                            :value="area.id"
                            :selected="area.id === responsible?.area_id"
                        >
                            {{ area.name }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.area_id" />
                </div>
                <label v-if="isEditing" class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0" />
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        :checked="responsible?.is_active"
                    />
                    Activo
                </label>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="secondary"
                            >Cancelar</Button
                        >
                    </DialogClose>
                    <Button :disabled="processing">Guardar</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
