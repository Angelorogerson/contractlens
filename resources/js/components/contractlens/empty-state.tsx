import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';

/** Leerer Zustand mit nächster Aktion (UI-10). */
export function EmptyState({
    title,
    description,
    action,
    children,
}: {
    title: string;
    description?: string;
    action?: {
        label: string;
        href: NonNullable<InertiaLinkProps['href']>;
    };
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-start gap-3 rounded-xl border border-dashed p-6">
            <p className="font-medium">{title}</p>
            {description && (
                <p className="text-sm text-muted-foreground">{description}</p>
            )}
            {action && (
                <Button asChild>
                    <Link href={action.href}>{action.label}</Link>
                </Button>
            )}
            {children}
        </div>
    );
}
