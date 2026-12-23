<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import BranchController from '@/actions/App/Http/Controllers/BranchController';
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
import type { Branch } from '@/types';

const props = defineProps<{
    open: boolean;
    branch?: Branch | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isEditing = computed(() => props.branch != null);

const formBinding = computed(() =>
    props.branch
        ? BranchController.update.form(props.branch.id)
        : BranchController.store.form(),
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="branch?.id ?? 'create'"
                v-bind="formBinding"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                :reset-on-success="!isEditing"
                v-slot="{ errors, processing }"
                @success="emit('update:open', false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Editar sucursal' : 'Nueva sucursal' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? branch?.name
                                : 'Registra una sede de la organización'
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
                    <Label for="branch-name">Nombre</Label>
                    <Input
                        id="branch-name"
                        name="name"
                        :default-value="branch?.name ?? ''"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="branch-code">Código</Label>
                    <Input
                        id="branch-code"
                        name="code"
                        :default-value="branch?.code ?? ''"
                        required
                    />
                    <InputError :message="errors.code" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="branch-address">Dirección</Label>
                    <Input
                        id="branch-address"
                        name="address"
                        :default-value="branch?.address ?? ''"
                    />
                    <InputError :message="errors.address" />
                </div>
                <label v-if="isEditing" class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0" />
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        :checked="branch?.is_active"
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
