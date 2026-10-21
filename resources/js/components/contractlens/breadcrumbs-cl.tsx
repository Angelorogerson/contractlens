import { t } from '@/i18n';
import { show as apiShow } from '@/routes/apis';
import { show as comparisonShow } from '@/routes/apis/comparisons';
import type { BreadcrumbItem } from '@/types';

type ApiRef = { name: string; slug: string };

/**
 * Breadcrumbs „API-Name › Version (Ziel) › Vergleich“ bzw. „… › Impact“ (UI-2).
 * Wird als Layout-Prop an die Breadcrumb-Komponente des Kits übergeben.
 */
export function breadcrumbsCl(
    api: ApiRef,
    tail?: {
        comparison: { id: number; target: { label: string } };
        page: 'comparison' | 'impact';
    },
    extra?: string,
): BreadcrumbItem[] {
    const items: BreadcrumbItem[] = [
        { title: api.name, href: apiShow(api.slug) },
    ];

    if (tail) {
        const comparisonHref = comparisonShow({
            api: api.slug,
            comparison: tail.comparison.id,
        });
        items.push({
            title: tail.comparison.target.label,
            href: comparisonHref,
        });
        items.push({
            title:
                tail.page === 'impact'
                    ? t('pages.impact.title')
                    : t('pages.comparison.title'),
            href: comparisonHref,
        });
    }

    if (extra) {
        items.push({ title: extra, href: apiShow(api.slug) });
    }

    return items;
}
