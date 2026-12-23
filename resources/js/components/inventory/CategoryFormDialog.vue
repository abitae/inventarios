<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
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
import type { Category } from '@/types';

const props = defineProps<{
    open: boolean;
    category?: Category | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isEditing = computed(() => props.category != null);

const formBinding = computed(() =>
    props.category
        ? CategoryController.update.form(props.category.id)
        : CategoryController.store.form(),
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="category?.id ?? 'create'"
                v-bind="formBinding"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                :reset-on-success="!isEditing"
                v-slot="{ errors, processing }"
                @success="emit('update:open', false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Editar categoría' : 'Nueva categoría' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? category?.name
                                : 'Agrupa activos del mismo tipo'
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
                    <Label for="category-name">Nombre</Label>
                    <Input
                        id="category-name"
                        name="name"
                        :default-value="category?.name ?? ''"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="category-code">Código</Label>
                    <Input
                        id="category-code"
                        name="code"
                        :default-value="category?.code ?? ''"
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
                        :checked="category?.is_active"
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
