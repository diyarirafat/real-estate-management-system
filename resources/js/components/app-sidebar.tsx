import { Link } from '@inertiajs/react';
import {
    Building2,
    FileText,
    GitBranch,
    LayoutDashboard,
    Settings,
    ShieldCheck,
    Users,
    Wallet,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { usePermission } from '@/hooks/use-permission';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import type { NavItem } from '@/types';

const settingsItems: NavItem[] = [
    {
        title: 'Settings',
        href: editProfile(),
        icon: Settings,
    },
];

export function AppSidebar() {
    const { can } = usePermission();

    const overviewItems: NavItem[] = [];

    if (can('dashboard.view')) {
        overviewItems.push({
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutDashboard,
        });
    }

    const managementItems: NavItem[] = [];

    // User Management

    if (can('users.manage')) {
        managementItems.push({
            title: 'Users',
            href: '/users',
            icon: Users,
        });
    }

    // Role Management

    if (can('roles.manage')) {
        managementItems.push({
            title: 'Roles & Permissions',
            href: '/roles',
            icon: ShieldCheck,
        });
    }

    // Branch Management

    if (can('branches.manage')) {
        managementItems.push({
            title: 'Branches',
            href: '/branches',
            icon: GitBranch,
        });
    }

    // Property Management

    if (can('properties.view')) {
        managementItems.push({
            title: 'Properties',
            href: '/properties',
            icon: Building2,
        });
    }

    // Customer Management

    if (can('customers.manage')) {
        managementItems.push({
            title: 'Customers',
            href: '/customers',
            icon: Users,
        });
    }

    // Agreement Management

    if (can('agreements.create')) {
        managementItems.push({
            title: 'Agreements',
            href: '/agreements',
            icon: FileText,
        });
    }

    // Financial Management

    if (can('finance.view')) {
        managementItems.push({
            title: 'Financial Management',
            href: '/transactions',
            icon: Wallet,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="border-b border-sidebar-border p-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-transparent"
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-2 py-3">
                <NavMain title="Overview" items={overviewItems} />

                {managementItems.length > 0 && (
                    <NavMain title="Management" items={managementItems} />
                )}
            </SidebarContent>

            <SidebarFooter className="gap-2 border-t border-sidebar-border">
                <NavMain items={settingsItems} />

                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
