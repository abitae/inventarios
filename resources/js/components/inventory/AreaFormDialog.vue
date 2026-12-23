<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import AreaController from '@/actions/App/Http/Controllers/AreaController';
import InputError from '@/components/InputError.vue';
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
import type { Area } from '@/types';

const props = defineProps<{
    open: boolean;
    area?: Area | null;
    branchId: number;
    branchName: string;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isEditing = computed(() => props.area != null);

const formBinding = computed(() =>
    props.area
        ? AreaController.update.form(props.area.id)
        : AreaController.store.form(),
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="area?.id ?? `create-${branchId}`"
                v-bind="formBinding"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                :reset-on-success="!isEditing"
                v-slot="{ errors, processing }"
                @success="emit('update:open', false)"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        isEditing ? 'Editar área' : 'Nueva área'
                    }}</DialogTitle>
                    <DialogDescription>
                        {{ isEditing ? area?.name : `Área de ${branchName}` }}
                    </DialogDescription>
                </DialogHeader>

                <input type="hidden" name="branch_id" :value="branchId" />
                <input
                    v-if="!isEditing"
                    type="hidden"
                    name="is_active"
                    value="1"
                />

                <div class="grid gap-1.5">
                    <Label for="area-name">Nombre</Label>
                    <Input
                        id="area-name"
                        name="name"
                        :default-value="area?.name ?? ''"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="area-code">Código</Label>
                    <Input
                        id="area-code"
                        name="code"
                        :default-value="area?.code ?? ''"
                        required
                    />
                    <InputError :message="errors.code" />
                </div>
                <label v-if="isEditing" class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0" />
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        :checked="area?.is_active"
                    />
                    Activa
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
