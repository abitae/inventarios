<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import type { AssetImage } from '@/types';

defineProps<{
    images?: AssetImage[];
    error?: string;
    remaining?: number;
}>();
</script>

<template>
    <div class="grid gap-1.5">
        <Label for="asset-images">Imágenes</Label>
        <div
            v-if="images && images.length > 0"
            class="flex flex-wrap gap-2"
        >
            <img
                v-for="image in images"
                :key="image.id"
                :src="image.url"
                :alt="image.original_name"
                class="size-14 rounded-md border object-cover"
            />
        </div>
        <input
            v-if="remaining === undefined || remaining > 0"
            id="asset-images"
            type="file"
            name="images[]"
            multiple
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            class="border-input file:text-foreground h-9 w-full min-w-0 rounded-md border bg-transparent px-3 py-1 text-sm file:mr-2 file:border-0 file:bg-transparent file:text-sm file:font-medium"
        />
        <p class="text-muted-foreground text-xs">
            JPG, PNG o WEBP. Máximo 4 MB por imagen y hasta 8 por activo.
            <span v-if="remaining !== undefined && remaining > 0">
                Puede agregar {{ remaining }} más.
            </span>
            <span v-else-if="remaining === 0">
                Este activo ya tiene el máximo de imágenes.
            </span>
        </p>
        <InputError :message="error" />
    </div>
</template>
