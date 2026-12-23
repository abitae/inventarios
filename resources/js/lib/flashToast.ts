import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

function firstErrorMessage(errors: Record<string, string | string[]>): string | undefined {
    const first = Object.values(errors)[0];

    if (Array.isArray(first)) {
        return first[0];
    }

    return first;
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

    router.on('httpException', () => {
        toast.error('No se pudo completar la solicitud.');
    });

    router.on('networkError', () => {
        toast.error('No hay conexión con el servidor.');
    });
}
