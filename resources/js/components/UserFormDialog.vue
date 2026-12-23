<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import UserController from '@/actions/App/Http/Controllers/UserController';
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
import type { User, UserRoleValue } from '@/types';

const props = defineProps<{
    open: boolean;
    user: User | null;
    roles: { value: UserRoleValue; label: string }[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const formBinding = computed(() =>
    props.user
        ? UserController.update.form(props.user.id)
        : UserController.store.form(),
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="user?.id ?? 'create'"
                v-bind="formBinding"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                :reset-on-success="user === null"
                v-slot="{ errors, processing }"
                @success="emit('update:open', false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ user ? 'Editar usuario' : 'Nuevo usuario' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            user
                                ? user.name
                                : 'Recibirá un enlace en su correo para definir su contraseña'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-1.5">
                    <Label for="user-name">Nombre</Label>
                    <Input
                        id="user-name"
                        name="name"
                        :default-value="user?.name ?? ''"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="user-email">Correo</Label>
                    <Input
                        id="user-email"
                        type="email"
                        name="email"
                        :default-value="user?.email ?? ''"
                        required
                    />
                    <InputError :message="errors.email" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="user-role">Rol</Label>
                    <NativeSelect id="user-role" name="role" required>
                        <option
                            v-for="role in roles"
                            :key="role.value"
                            :value="role.value"
                            :selected="
                                role.value === (user?.role ?? 'consulta')
                            "
                        >
                            {{ role.label }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.role" />
                </div>
                <label v-if="user" class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0" />
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        :checked="user.is_active"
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
