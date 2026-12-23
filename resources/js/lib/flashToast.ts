import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

function firstErrorMessage(
    errors: Record<string, string | string[]>,
): string | undefined {
    const first = Object.values(errors)[0];

    if (Array.isArray(first)) {
        return first[0];
    }

    return first;
}

function httpErrorMessage(status: number): string {
    switch (status) {
        case 403:
            return 'No tienes permiso para realizar esta acción.';
        case 413:
            return 'Los archivos superan el tamaño que admite el servidor.';
        default:
            return 'No se pudo completar la solicitud.';
    }
}

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const data = event.detail.flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        const notify = toast[data.type] ?? toast;
        notify(data.message);
    });

    router.on('error', (event) => {
        const message = firstErrorMessage(event.detail.errors);

        if (message) {
            toast.error(message);
        }
    });

    router.on('httpException', (event) => {
        toast.error(httpErrorMessage(event.detail.response.status));
    });

    router.on('networkError', () => {
        toast.error('No hay conexión con el servidor.');
    });
}
