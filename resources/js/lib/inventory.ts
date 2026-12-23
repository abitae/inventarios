import type { AssetMovementTypeValue, AssetStatusValue, OptionItem } from '@/types';

export const statusLabels: Record<AssetStatusValue, string> = {
    disponible: 'Disponible',
    asignado: 'Asignado',
    en_reparacion: 'En reparación',
    dado_de_baja: 'Dado de baja',
};

export const movementLabels: Record<AssetMovementTypeValue, string> = {
    alta: 'Alta',
    asignacion: 'Asignación',
    traslado: 'Traslado',
    cambio_estado: 'Cambio de estado',
    baja: 'Baja',
};

export function selectableOptions(
    items: OptionItem[],
    currentId?: number | null,
): OptionItem[] {
    return items.filter(
        (item) => item.is_active !== false || item.id === currentId,
    );
}

export function statusChartColor(status: AssetStatusValue): string {
    return {
        disponible: '#059669',
        asignado: '#0284c7',
        en_reparacion: '#d97706',
        dado_de_baja: '#737373',
    }[status];
}

export function statusBadgeClass(status: AssetStatusValue): string {
    return {
        disponible: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
        asignado: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200',
        en_reparacion: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
        dado_de_baja: 'bg-neutral-200 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-200',
    }[status];
}
