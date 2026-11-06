import { router } from '@inertiajs/react';
import { Repeat } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/contractlens/confirm-dialog';
import { EmptyState } from '@/components/contractlens/empty-state';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { t } from '@/i18n';
import {
    carriedHint,
    EXPIRY_OPTIONS,
    expiryLabel,
    expiryText,
} from '@/lib/acceptance-expiry';
import type { Expiry } from '@/lib/acceptance-expiry';
import { carryAcceptances } from '@/routes/apis';
import { destroy as destroyAcceptance } from '@/routes/apis/acceptances';
import type { CarriedAcceptanceItem } from '@/types/contractlens';

/** K16: Kennzeichnung „übernommen aus früherem Vergleich“ in der Diff-Ansicht. */
export function CarriedBadge({ expiresAt }: { expiresAt: string | null }) {
    const hint = carriedHint(expiresAt);

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span>
                    <Badge variant="outline">
                        <Repeat aria-hidden="true" />
                        {t('pages.acceptances.badge')}
                        <span className="sr-only">: {hint}</span>
                    </Badge>
                </span>
            </TooltipTrigger>
            <TooltipContent>{hint}</TooltipContent>
        </Tooltip>
    );
}

/** Auswahl der Gültigkeit im Akzeptieren-Dialog (nur mit Opt-in der API). */
export function ExpirySelect({
    id,
    value,
    onChange,
}: {
    id: string;
    value: Expiry;
    onChange: (value: Expiry) => void;
}) {
    return (
        <div className="grid gap-2">
            <label htmlFor={id} className="text-sm font-medium">
                {t('pages.acceptances.expiry_label')}
            </label>
            <select
                id={id}
                value={value}
                onChange={(e) => onChange(e.target.value as Expiry)}
                className="native-field py-1.5"
            >
                {EXPIRY_OPTIONS.map((option) => (
                    <option key={option} value={option}>
                        {expiryLabel(option)}
                    </option>
                ))}
            </select>
        </div>
    );
}

/**
 * K16: Opt-in je API und Liste der aktiven Signatur-Akzeptanzen mit Widerruf (Bestätigungsdialog).
 * Standard ist aus; dann gilt eine Akzeptanz nur im Vergleich, in dem sie gesetzt wurde (E-33/E-37).
 */
export function CarriedAcceptancesPanel({
    api,
    items,
}: {
    api: { slug: string; carry_acceptances: boolean };
    items: CarriedAcceptanceItem[];
}) {
    const [processing, setProcessing] = useState(false);

    return (
        <section
            aria-labelledby="carried-acceptances-heading"
            className="flex flex-col gap-3 panel p-3"
        >
            <h2 id="carried-acceptances-heading" className="sr-only">
                {t('pages.acceptances.heading')}
            </h2>
            <div className="flex flex-col gap-1">
                <label className="inline-flex items-center gap-2 font-medium">
                    <input
                        type="checkbox"
                        role="switch"
                        checked={api.carry_acceptances}
                        disabled={processing}
                        aria-describedby="carry-acceptances-help"
                        onChange={(e) =>
                            router.patch(
                                carryAcceptances.url(api.slug),
                                { carry_acceptances: e.target.checked },
                                {
                                    preserveScroll: true,
                                    onStart: () => setProcessing(true),
                                    onFinish: () => setProcessing(false),
                                },
                            )
                        }
                        className="size-4 accent-primary"
                    />
                    {t('pages.acceptances.opt_in.label')}
                </label>
                <p
                    id="carry-acceptances-help"
                    className="text-sm text-muted-foreground"
                >
                    {t('pages.acceptances.opt_in.help')}
                </p>
            </div>

            {(api.carry_acceptances || items.length > 0) && (
                <AcceptanceList
                    slug={api.slug}
                    items={items}
                    active={api.carry_acceptances}
                />
            )}
        </section>
    );
}

function AcceptanceList({
    slug,
    items,
    active,
}: {
    slug: string;
    items: CarriedAcceptanceItem[];
    active: boolean;
}) {
    return (
        <div className="flex flex-col gap-2 border-t pt-3">
            <h3 className="font-semibold">{t('pages.acceptances.heading')}</h3>
            <p className="text-sm text-muted-foreground">
                {active
                    ? t('pages.acceptances.description')
                    : t('pages.acceptances.inactive')}
            </p>
            {items.length === 0 ? (
                <EmptyState title={t('pages.acceptances.empty')} />
            ) : (
                <div
                    role="region"
                    aria-label={t('pages.acceptances.caption')}
                    tabIndex={0}
                    className="overflow-x-auto"
                >
                    <table className="w-full text-left text-sm">
                        <caption className="sr-only">
                            {t('pages.acceptances.caption')}
                        </caption>
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                <th scope="col" className="p-2 font-medium">
                                    {t('pages.acceptances.change')}
                                </th>
                                <th scope="col" className="p-2 font-medium">
                                    {t('pages.acceptances.reason')}
                                </th>
                                <th scope="col" className="p-2 font-medium">
                                    {t('pages.acceptances.valid')}
                                </th>
                                <th scope="col" className="p-2 font-medium">
                                    {t('pages.acceptances.carried')}
                                </th>
                                <th scope="col" className="p-2 font-medium">
                                    <span className="sr-only">
                                        {t('pages.acceptances.actions')}
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.map((item) => (
                                <AcceptanceRow
                                    key={item.id}
                                    slug={slug}
                                    item={item}
                                />
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}

function AcceptanceRow({
    slug,
    item,
}: {
    slug: string;
    item: CarriedAcceptanceItem;
}) {
    const [processing, setProcessing] = useState(false);

    return (
        <tr className="border-b align-top">
            <th scope="row" className="p-2 font-normal">
                <span className="font-medium">
                    {t(`rules.${item.code}.title`)}
                </span>
                <span className="block font-mono text-xs break-all text-muted-foreground">
                    {item.display_location}
                </span>
            </th>
            <td className="p-2 break-words">{item.reason}</td>
            <td className="p-2 whitespace-nowrap">
                {expiryText(item.expires_at)}
            </td>
            <td className="p-2 whitespace-nowrap">
                {t('pages.acceptances.carried_count', {
                    count: item.carried_count,
                })}
            </td>
            <td className="p-2 text-right">
                <ConfirmDialog
                    title={t('pages.acceptances.revoke_title')}
                    description={t('pages.acceptances.revoke_text')}
                    confirmLabel={t('pages.acceptances.revoke')}
                    processing={processing}
                    onConfirm={(done) =>
                        router.delete(
                            destroyAcceptance.url({
                                api: slug,
                                acceptance: item.id,
                            }),
                            {
                                preserveScroll: true,
                                onStart: () => setProcessing(true),
                                onFinish: () => {
                                    setProcessing(false);
                                    done();
                                },
                            },
                        )
                    }
                    trigger={
                        <Button variant="outline" size="sm">
                            {t('pages.acceptances.revoke')}
                            <span className="sr-only">
                                {' '}
                                {t('pages.acceptances.revoke_label', {
                                    location: item.display_location,
                                })}
                            </span>
                        </Button>
                    }
                />
            </td>
        </tr>
    );
}
