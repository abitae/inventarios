<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AssetTransferController from '@/actions/App/Http/Controllers/AssetTransferController';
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
import { Label } from '@/components/ui/label';
import type { Asset, OptionItem } from '@/types';

const props = defineProps<{
    open: boolean;
    asset: Asset;
    branches: OptionItem[];
    areas: OptionItem[];
    responsibles: OptionItem[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const branchId = ref(String(props.asset.branch_id));

const filteredAreas = computed(() =>
    props.areas.filter((area) => area.branch_id === Number(branchId.value)),
);

watch(
    () => [props.open, props.asset.branch_id] as const,
    ([open]) => {
        if (open) {
            branchId.value = String(props.asset.branch_id);
        }
    },
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="`${asset.id}-${asset.branch_id}-${asset.area_id}-${asset.responsible_id}`"
                v-bind="AssetTransferController.store.form(asset.id)"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                v-slot="{ errors, processing }"
                @success="emit('update:open', false)"
            >
                <DialogHeader>
                    <DialogTitle>Traslado / asignación</DialogTitle>
                    <DialogDescription>
                        {{ asset.code }} · {{ asset.name }}
                    </DialogDescription>
                </DialogHeader>

                <InputError :message="errors.asset" />

                <div class="grid gap-1.5">
                    <Label for="transfer-branch-id">Sucursal</Label>
                    <NativeSelect
                        id="transfer-branch-id"
                        name="branch_id"
                        required
                        @change="
                            branchId = ($event.target as HTMLSelectElement)
                                .value
                        "
                    >
                        <option
                            v-for="branch in branches"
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
                    <Label for="transfer-area-id">Área</Label>
                    <NativeSelect id="transfer-area-id" name="area_id" required>
                        <option
                            v-for="area in filteredAreas"
                            :key="area.id"
                            :value="area.id"
                            :selected="area.id === asset.area_id"
                        >
                            {{ area.name }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.area_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="transfer-responsible-id">Responsable</Label>
                    <NativeSelect
                        id="transfer-responsible-id"
                        name="responsible_id"
                    >
                        <option value="">Sin responsable</option>
                        <option
                            v-for="responsible in responsibles"
                            :key="responsible.id"
                            :value="responsible.id"
                            :selected="responsible.id === asset.responsible_id"
                        >
                            {{ responsible.name }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.responsible_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="transfer-notes">Notas</Label>
                    <textarea
                        id="transfer-notes"
                        name="notes"
                        class="min-h-16 rounded-md border border-input px-3 py-2 text-sm"
                    />
                </div>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="secondary"
                            >Cancelar</Button
                        >
                    </DialogClose>
                    <Button :disabled="processing">Registrar movimiento</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
