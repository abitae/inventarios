<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Building2,
    ClipboardCheck,
    History,
    LayoutGrid,
    Package,
    Tags,
    UserCog,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard } from '@/routes';
import { index as assetsIndex } from '@/routes/assets';
import { index as branchesIndex } from '@/routes/branches';
import { index as categoriesIndex } from '@/routes/categories';
import { index as countsIndex } from '@/routes/counts';
import { movements as movementsReport } from '@/routes/reports';
import { index as responsiblesIndex } from '@/routes/responsibles';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

const { can } = usePermissions();

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Sucursales',
        href: branchesIndex(),
        icon: Building2,
    },
    {
        title: 'Responsables',
        href: responsiblesIndex(),
        icon: Users,
    },
    {
        title: 'Activos',
        href: assetsIndex(),
        icon: Package,
    },
    {
        title: 'Categorías',
        href: categoriesIndex(),
        icon: Tags,
    },
    {
        title: 'Conteos',
        href: countsIndex(),
        icon: ClipboardCheck,
    },
    {
        title: 'Movimientos',
        href: movementsReport(),
        icon: History,
    },
    ...(can('manage-users')
        ? [{ title: 'Usuarios', href: usersIndex(), icon: UserCog }]
        : []),
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
