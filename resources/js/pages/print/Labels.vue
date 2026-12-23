<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PaginationLinks from '@/components/PaginationLinks.vue';
import PrintToolbar from '@/components/PrintToolbar.vue';
import type { Paginated } from '@/types';

defineProps<{
    labels: Paginated<{
        id: number;
        code: string;
        name: string;
        qr: string;
    }> & {
        total: number;
    };
}>();
</script>

<template>
    <Head title="Etiquetas QR" />

    <main class="min-h-screen bg-white p-6 text-black print:p-0">
        <PrintToolbar>
            <span class="text-xs">
                {{ labels.total }} etiqueta(s). Se imprime la página visible.
            </span>
            <PaginationLinks :links="labels.links" />
        </PrintToolbar>

        <p v-if="labels.data.length === 0" class="text-sm">
            No hay activos que coincidan con los filtros.
        </p>

        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 print:grid-cols-3">
            <div
                v-for="label in labels.data"
                :key="label.id"
                class="flex break-inside-avoid items-center gap-2 rounded border border-black/30 p-2"
            >
                <!-- SVG generado por el servidor a partir de la URL del activo -->
                <div
                    class="size-20 shrink-0 [&>svg]:size-full"
                    v-html="label.qr"
                />
                <div class="min-w-0">
                    <p class="text-sm font-semibold">{{ label.code }}</p>
                    <p class="line-clamp-3 text-xs">{{ label.name }}</p>
                </div>
            </div>
        </div>
    </main>
</template>
