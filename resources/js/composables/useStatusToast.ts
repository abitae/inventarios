import { watch } from 'vue';
import { toast } from 'vue-sonner';

export function useStatusToast(
    status: () => string | undefined,
    message?: string | ((value: string) => string | undefined),
): void {
    watch(
        status,
        (value) => {
            if (!value) {
                return;
            }

            const text =
                typeof message === 'function'
                    ? message(value)
                    : (message ?? value);

            if (text) {
                toast.success(text);
            }
        },
        { immediate: true },
    );
}
