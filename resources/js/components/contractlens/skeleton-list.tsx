import { Skeleton } from '@/components/ui/skeleton';
import { t } from '@/i18n';

/** Ladezustand als Skeleton statt Spinner (UI-8). */
export function SkeletonList({ rows = 3 }: { rows?: number }) {
    return (
        <div role="status" aria-live="polite" className="flex flex-col gap-2">
            <span className="sr-only">{t('components.skeleton')}</span>
            {Array.from({ length: rows }, (_, i) => (
                <Skeleton key={i} className="h-10 w-full" />
            ))}
        </div>
    );
}
