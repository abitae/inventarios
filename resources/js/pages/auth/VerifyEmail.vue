<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { useStatusToast } from '@/composables/useStatusToast';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Verificación de correo',
        description:
            'Verifique su correo electrónico con el enlace que acabamos de enviarle.',
    },
});

const props = defineProps<{
    status?: string;
}>();

useStatusToast(
    () => props.status,
    (value) =>
        value === 'verification-link-sent'
            ? 'Se envió un nuevo enlace de verificación al correo electrónico registrado.'
            : value,
);
</script>

<template>
    <Head title="Verificación de correo" />

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <Button :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />
            Reenviar correo de verificación
        </Button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            Cerrar sesión
        </TextLink>
    </Form>
</template>
