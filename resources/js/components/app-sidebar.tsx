import { Link, usePage } from '@inertiajs/react';
import { Activity, BookOpen, Boxes, LayoutGrid, Settings } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/i18n';
import { dashboard, rules, status } from '@/routes';
import { show as apiShow } from '@/routes/apis';
import { edit as profileEdit } from '@/routes/profile';
import type { NavItem } from '@/types';

// UI-1: Dashboard, Liste der eigenen APIs (max. 20, dann „Alle anzeigen“), Einstellungen
const mainNavItems: NavItem[] = [
    {
        title: t('nav.dashboard'),
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const settingsNavItems: NavItem[] = [
    {
        // F11: Regeln, Urteilslogik und Begriffe nachschlagen
        title: t('nav.rules'),
        href: rules(),
        icon: BookOpen,
    },
    {
        title: t('nav.settings'),
        href: profileEdit(),
        icon: Settings,
    },
];

// Funktion 10: Systemstatus unten in der Sidebar (Betrieb, nicht Fachlichkeit)
const footerNavItems: NavItem[] = [
    {
        title: t('nav.status'),
        href: status(),
        icon: Activity,
    },
];

function NavApis() {
    const { sidebarApis, sidebarApisMore } = usePage().props;
    const { isCurrentUrl } = useCurrentUrl();

    if (sidebarApis.length === 0) {
        return null;
    }

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>{t('nav.apis')}</SidebarGroupLabel>
            <SidebarMenu>
                {sidebarApis.map((api) => (
                    <SidebarMenuItem key={api.slug}>
                        <SidebarMenuButton
                            asChild
                            isActive={isCurrentUrl(apiShow(api.slug))}
                            tooltip={{ children: api.name }}
                        >
                            <Link href={apiShow(api.slug)} prefetch>
                                <Boxes aria-hidden="true" />
                                <span>{api.name}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                ))}
                {sidebarApisMore && (
                    <SidebarMenuItem>
                        <SidebarMenuButton asChild>
                            <Link href={dashboard()}>
                                <span>{t('nav.show_all')}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                )}
            </SidebarMenu>
        </SidebarGroup>
    );
}

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                <NavApis />
                <NavMain items={settingsNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavMain items={footerNavItems} />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
