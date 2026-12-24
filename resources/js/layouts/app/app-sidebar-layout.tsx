import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { DemoAccountBanner } from '@/components/contractlens/demo-account-banner';
import { WorkerMissingBanner } from '@/components/contractlens/worker-missing-banner';
import { SiteLinks } from '@/components/site-links';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <DemoAccountBanner />
                <WorkerMissingBanner />
                {children}
                <SiteLinks className="mt-auto px-4 py-6 text-xs text-muted-foreground md:px-6" />
            </AppContent>
        </AppShell>
    );
}
