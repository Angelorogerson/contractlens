import { t } from '@/i18n';
import { verdictMeta } from '@/lib/severity';
import { cn } from '@/lib/utils';
import type { Banner, Verdict } from '@/types/contractlens';

/** Release-Urteil oben auf der Diff-Seite (10.4.6): Icon + Text + Farbe, role="status". */
export function VerdictBanner({
    verdict,
    banner,
}: {
    verdict: Verdict;
    banner: Banner;
}) {
    const meta = verdictMeta[verdict];
    const Icon = meta.icon;

    return (
        <div
            role="status"
            className={cn(
                'flex items-center gap-3 rounded-xl border px-4 py-3 text-base font-semibold',
                meta.className,
            )}
        >
            <Icon className="size-6 shrink-0" aria-hidden="true" />
            <span className="flex flex-col gap-0.5">
                <span>{t(`verdict.banner.${verdict}`, banner)}</span>
                <span className="text-sm font-normal">
                    {t(`verdict.explain.${verdict}`)}
                </span>
            </span>
        </div>
    );
}
