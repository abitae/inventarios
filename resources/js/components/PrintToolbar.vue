<script setup lang="ts">
import { Button } from '@/components/ui/button';

function print(): void {
    window.print();
}
</script>

<template>
    <div class="mb-6 flex flex-wrap items-center gap-3 print:hidden">
        <Button size="sm" @click="print">Imprimir o guardar como PDF</Button>
        <slot />
    </div>
</template>
