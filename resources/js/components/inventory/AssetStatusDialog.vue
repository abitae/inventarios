<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import AssetStatusController from '@/actions/App/Http/Controllers/AssetStatusController';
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
import { usePermissions } from '@/composables/usePermissions';
import type { Asset, OptionItem, StatusOption } from '@/types';

const { can } = usePermissions();

const props = defineProps<{
    open: boolean;
    asset: Asset;
    responsibles: OptionItem[];
    statuses: StatusOption[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const availableStatuses = computed(() =>
    props.statuses.filter(
        (status) => status.value !== 'dado_de_baja' || can('retire-assets'),
    ),
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="`${asset.id}-${asset.status}-${asset.responsible_id}`"
                v-bind="AssetStatusController.store.form(asset.id)"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                v-slot="{ errors, processing }"
                @success="emit('update:open', false)"
            >
                <DialogHeader>
                    <DialogTitle>Cambio de estado</DialogTitle>
                    <DialogDescription>
                        {{ asset.code }} · {{ asset.name }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-1.5">
                    <Label for="status-value">Estado</Label>
                    <NativeSelect id="status-value" name="status" required>
                        <option
                            v-for="status in availableStatuses"
                            :key="status.value"
                            :value="status.value"
                            :selected="status.value === asset.status"
                        >
                            {{ status.label }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.status" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="status-responsible-id">Responsable</Label>
                    <NativeSelect
                        id="status-responsible-id"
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
                    <Label for="status-notes">Notas</Label>
                    <textarea
                        id="status-notes"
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
                    <Button :disabled="processing">Actualizar estado</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
