<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import UserAccessLinkController from '@/actions/App/Http/Controllers/UserAccessLinkController';
import Heading from '@/components/Heading.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import UserFormDialog from '@/components/UserFormDialog.vue';
import { dashboard } from '@/routes';
import { index } from '@/routes/users';
import type { User, UserRoleValue } from '@/types';

const props = defineProps<{
    users: User[];
    roles: { value: UserRoleValue; label: string }[];
}>();

const formOpen = ref(false);
const editingUser = ref<User | null>(null);

function openForm(user: User | null): void {
    editingUser.value = user;
    formOpen.value = true;
}

function roleLabel(value: UserRoleValue): string {
    return props.roles.find((role) => role.value === value)?.label ?? value;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Usuarios', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Usuarios" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Usuarios"
                description="Personas que inician sesión y su rol"
            />
            <Button size="sm" @click="openForm(null)">Nuevo usuario</Button>
        </div>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="user in users" :key="user.id" class="border-t">
                    <td>{{ user.name }}</td>
                    <td class="text-muted-foreground">{{ user.email }}</td>
                    <td>{{ roleLabel(user.role) }}</td>
                    <td>
                        <Badge
                            :variant="user.is_active ? 'secondary' : 'outline'"
                            class="px-1.5 py-0 text-[10px]"
                        >
                            {{
                                !user.is_active
                                    ? 'Inactivo'
                                    : user.email_verified_at
                                      ? 'Activo'
                                      : 'Correo sin verificar'
                            }}
                        </Badge>
                    </td>
                    <td>
                        <div class="flex justify-end gap-1">
                            <Form
                                v-if="user.is_active"
                                v-bind="
                                    UserAccessLinkController.store.form(user.id)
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
                                    Enviar enlace de acceso
                                </Button>
                            </Form>
                            <Button
                                variant="outline"
                                size="sm"
                                class="h-7 px-2 text-xs"
                                @click="openForm(user)"
                            >
                                Editar
                            </Button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </InventoryTable>

        <UserFormDialog
            v-model:open="formOpen"
            :user="editingUser"
            :roles="roles"
        />
    </div>
</template>
