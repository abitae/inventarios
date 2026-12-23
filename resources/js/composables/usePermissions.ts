import { usePage } from '@inertiajs/vue3';
import type { Permission } from '@/types';

export function usePermissions(): { can: (permission: Permission) => boolean } {
    const page = usePage();

    return {
        can: (permission) => page.props.auth.permissions.includes(permission),
    };
}
