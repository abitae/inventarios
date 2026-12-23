<script setup lang="ts">
import { Form, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import AssetSpreadsheetController from '@/actions/App/Http/Controllers/AssetSpreadsheetController';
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
import { Label } from '@/components/ui/label';
import { template } from '@/routes/assets/import';

type ImportResult = {
    created: number;
    updated: number;
    unchanged: number;
    failed: number;
    errors: string[];
    warnings: string[];
};

defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const result = ref<ImportResult | null>(null);

const stopListening = router.on('flash', (event) => {
    const importResult = event.detail.flash?.importResult as
        | ImportResult
        | undefined;

    if (!importResult) {
        return;
    }

    result.value = importResult;
});

onMounted(() => {
    result.value = null;
});

onUnmounted(() => {
    stopListening();
});
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <Form
                v-bind="AssetSpreadsheetController.import.form()"
                class="space-y-3"
                :options="{ preserveScroll: true, preserveState: true }"
                reset-on-success
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>Importar activos</DialogTitle>
                    <DialogDescription>
                        Sube un archivo Excel .xlsx. El código de cada activo
                        nuevo se genera automáticamente.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-1.5">
                    <Label for="asset-import-file">Archivo</Label>
                    <input
                        id="asset-import-file"
                        type="file"
                        name="file"
                        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        required
                        class="text-xs file:mr-2 file:rounded-md file:border-0 file:bg-muted file:px-2 file:py-1"
                    />
                    <InputError :message="errors.file" />
                </div>

                <p class="text-xs text-muted-foreground">
                    Descarga la
                    <a
                        :href="template.url()"
                        class="underline underline-offset-4"
                    >
                        plantilla
                    </a>
                    y reemplaza la fila de ejemplo con tus activos. Nombre,
                    sucursal y área son obligatorios. Las fechas van como
                    DD/MM/AAAA.
                </p>
                <p class="text-xs text-muted-foreground">
                    Para actualizar activos existentes, usa el archivo de
                    Exportar Excel, que incluye la columna código.
                </p>

                <div v-if="result" class="rounded-md border p-2 text-xs">
                    <p>
                        {{ result.created }} creados,
                        {{ result.updated }} actualizados,
                        {{ result.unchanged }} sin cambios,
                        {{ result.failed }} con error.
                    </p>
                    <ul
                        v-if="result.errors.length > 0"
                        class="mt-2 max-h-32 list-disc space-y-1 overflow-y-auto pl-4 text-destructive"
                    >
                        <li v-for="error in result.errors" :key="error">
                            {{ error }}
                        </li>
                    </ul>
                    <ul
                        v-if="result.warnings.length > 0"
                        class="mt-2 max-h-32 list-disc space-y-1 overflow-y-auto pl-4 text-muted-foreground"
                    >
                        <li v-for="warning in result.warnings" :key="warning">
                            {{ warning }}
                        </li>
                    </ul>
                </div>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="secondary"
                            >Cerrar</Button
                        >
                    </DialogClose>
                    <Button :disabled="processing">Importar</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
