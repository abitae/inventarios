<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { login } from '@/routes';

defineOptions({
    layout: {
        title: 'Registro deshabilitado',
        description: 'El registro público no está disponible en este sistema',
    },
});
</script>

<template>
    <Head title="Registro deshabilitado" />

    <div class="text-center text-sm text-muted-foreground">
        El registro público está deshabilitado.
        <TextLink :href="login()">Iniciar sesión</TextLink>
    </div>
</template>
