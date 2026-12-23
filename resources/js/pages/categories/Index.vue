<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import ConfirmActionDialog from '@/components/ConfirmActionDialog.vue';
import Heading from '@/components/Heading.vue';
import CategoryFormDialog from '@/components/inventory/CategoryFormDialog.vue';
import InventoryTable from '@/components/InventoryTable.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard } from '@/routes';
import { index } from '@/routes/categories';
import type { Category } from '@/types';

defineProps<{
    categories: Category[];
}>();

const { can } = usePermissions();
const formOpen = ref(false);
const editingCategory = ref<Category | null>(null);

function openForm(category: Category | null): void {
    editingCategory.value = category;
    formOpen.value = true;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Categorías', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Categorías" />

    <div class="flex flex-col gap-3 p-3">
        <div class="flex items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Categorías"
                description="Tipos de activos"
            />
            <Button
                v-if="can('manage-catalogs')"
                size="sm"
                @click="openForm(null)"
            >
                Nueva categoría
            </Button>
        </div>

        <InventoryTable>
            <thead class="bg-muted/50 text-left">
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Activos</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="category in categories"
                    :key="category.id"
                    class="border-t"
                >
                    <td>{{ category.code }}</td>
                    <td>{{ category.name }}</td>
                    <td>{{ category.assets_count }}</td>
                    <td>
                        <Badge
                            :variant="
                                category.is_active ? 'secondary' : 'outline'
                            "
                            class="px-1.5 py-0 text-[10px]"
                        >
                            {{ category.is_active ? 'Activa' : 'Inactiva' }}
                        </Badge>
                    </td>
                    <td>
                        <div
                            v-if="can('manage-catalogs')"
                            class="flex justify-end gap-1"
                        >
                            <Button
                                variant="outline"
                                size="sm"
                                class="h-7 px-2 text-xs"
                                @click="openForm(category)"
                            >
                                Editar
                            </Button>
                            <ConfirmActionDialog
                                v-if="category.is_active"
                                title="Desactivar categoría"
                                :description="`La categoría ${category.name} dejará de estar disponible para activos nuevos.`"
                                confirm-label="Desactivar"
                                :form="
                                    CategoryController.destroy.form(category.id)
                                "
                            />
                        </div>
                    </td>
                </tr>
                <tr v-if="categories.length === 0">
                    <td
                        colspan="5"
                        class="py-4 text-center text-muted-foreground"
                    >
                        No hay categorías registradas.
                    </td>
                </tr>
            </tbody>
        </InventoryTable>

        <CategoryFormDialog
            v-model:open="formOpen"
            :category="editingCategory"
        />
    </div>
</template>
