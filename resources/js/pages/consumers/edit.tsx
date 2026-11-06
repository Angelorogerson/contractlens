import { Head, Link, router, useForm } from '@inertiajs/react';
import { Copy, Grid3x3, Trash2, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { breadcrumbsCl } from '@/components/contractlens/breadcrumbs-cl';
import { ConfirmDialog } from '@/components/contractlens/confirm-dialog';
import { EmptyState } from '@/components/contractlens/empty-state';
import {
    UsageConfirm,
    UsageExport,
    UsageImport,
} from '@/components/contractlens/usage-list-panel';
import type { UsageConfirmation } from '@/components/contractlens/usage-list-panel';
import { UsageSearch, UsageTree } from '@/components/contractlens/usage-tree';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/i18n';
import { mergeImported } from '@/lib/usage-list';
import { impact } from '@/routes/apis/comparisons';
import { destroy, update } from '@/routes/apis/consumers';
import { create as versionCreate } from '@/routes/apis/versions';
import type { TreeNode } from '@/types/contractlens';

type Props = {
    api: { name: string; slug: string };
    consumer: { id: number; name: string; contact_note: string | null };
    prefixes: string[];
    version: { id: number; label: string } | null;
    roots: TreeNode[];
    latestComparisonId: number | null;
    orphanedPrefixes: string[];
    otherConsumers: { id: number; name: string; prefixes: string[] }[];
    usageExport: string;
    maxPrefixes: number;
    usageConfirmation: UsageConfirmation;
};

/** Consumer bearbeiten: Name, Kontakt und Nutzung per Baum (10.4.7). */
export default function ConsumerEdit({
    api,
    consumer,
    prefixes,
    version,
    roots,
    latestComparisonId,
    orphanedPrefixes,
    otherConsumers,
    usageExport,
    maxPrefixes,
    usageConfirmation,
}: Props) {
    const donors = otherConsumers.filter((c) => c.prefixes.length > 0);
    const [donorId, setDonorId] = useState(() =>
        donors[0] ? String(donors[0].id) : '',
    );
    const [copiedFrom, setCopiedFrom] = useState<string | null>(null);
    const params = { api: api.slug, consumer: consumer.id };
    const form = useForm({
        name: consumer.name,
        contact_note: consumer.contact_note ?? '',
        prefixes,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(update.url(params), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    };

    const prefixErrors = Object.entries(form.errors)
        .filter(([key]) => key.startsWith('prefixes'))
        .map(([, message]) => message);

    return (
        <>
            <Head title={t('pages.consumer.title')} />
            <div className="page-container">
                <div className="page-header">
                    <h1 className="page-title">{t('pages.consumer.title')}</h1>
                    <ConfirmDialog
                        trigger={
                            <Button variant="destructive">
                                <Trash2 aria-hidden="true" />
                                {t('pages.consumer.delete')}
                            </Button>
                        }
                        description={t('pages.consumer.delete_confirm')}
                        confirmLabel={t('pages.consumer.delete')}
                        onConfirm={(done) =>
                            router.delete(destroy.url(params), {
                                onFinish: done,
                            })
                        }
                    />
                </div>

                <form onSubmit={submit} className="flex flex-col gap-6">
                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="name">
                                {t('pages.consumer.name')}
                            </Label>
                            <Input
                                id="name"
                                required
                                maxLength={100}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            <InputError message={form.errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="contact_note">
                                {t('pages.consumer.contact')}
                            </Label>
                            <Input
                                id="contact_note"
                                maxLength={500}
                                value={form.data.contact_note}
                                onChange={(e) =>
                                    form.setData('contact_note', e.target.value)
                                }
                            />
                            <InputError message={form.errors.contact_note} />
                        </div>
                    </div>

                    <section className="flex flex-col gap-3">
                        <div>
                            <h2 className="text-lg font-semibold">
                                {t('pages.consumer.usage')}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {t('pages.consumer.usage_hint')}
                            </p>
                        </div>
                        {version === null ? (
                            <EmptyState
                                title={t('pages.consumer.empty.no_version')}
                                action={{
                                    label: t('pages.api.upload'),
                                    href: versionCreate(api.slug),
                                }}
                            />
                        ) : (
                            <>
                                <p className="text-xs text-muted-foreground">
                                    {t('pages.consumer.version', {
                                        label: version.label,
                                    })}
                                    {' · '}
                                    {t('pages.consumer.selected', {
                                        count: form.data.prefixes.length,
                                    })}
                                </p>
                                {visibleOrphans(
                                    orphanedPrefixes,
                                    form.data.prefixes,
                                ).length > 0 && (
                                    // F6: gespeicherte Nutzung ohne Gegenstück in der aktuellen Version
                                    <Alert>
                                        <TriangleAlert aria-hidden="true" />
                                        <AlertTitle>
                                            {t('pages.consumer.orphans.title')}
                                        </AlertTitle>
                                        <AlertDescription className="flex flex-col gap-2">
                                            <span>
                                                {t(
                                                    'pages.consumer.orphans.text',
                                                    {
                                                        label: version.label,
                                                    },
                                                )}
                                            </span>
                                            <ul className="flex flex-col gap-1">
                                                {visibleOrphans(
                                                    orphanedPrefixes,
                                                    form.data.prefixes,
                                                ).map((prefix) => (
                                                    <li
                                                        key={prefix}
                                                        className="flex flex-wrap items-center gap-2"
                                                    >
                                                        <code className="font-mono text-xs break-all">
                                                            {prefix}
                                                        </code>
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            aria-label={t(
                                                                'pages.consumer.orphans.remove_for',
                                                                { prefix },
                                                            )}
                                                            onClick={() =>
                                                                form.setData(
                                                                    'prefixes',
                                                                    form.data.prefixes.filter(
                                                                        (p) =>
                                                                            p !==
                                                                            prefix,
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            {t(
                                                                'pages.consumer.orphans.remove',
                                                            )}
                                                        </Button>
                                                    </li>
                                                ))}
                                            </ul>
                                        </AlertDescription>
                                    </Alert>
                                )}
                                {donors.length > 0 && (
                                    // F7: Auswahl eines ähnlichen Consumers übernehmen (erst „Speichern“ schreibt)
                                    <div className="flex flex-wrap items-end gap-2 text-sm">
                                        <div className="grid gap-1">
                                            <Label htmlFor="copy-from">
                                                {t('pages.consumer.copy_from')}
                                            </Label>
                                            <select
                                                id="copy-from"
                                                value={donorId}
                                                onChange={(e) =>
                                                    setDonorId(e.target.value)
                                                }
                                                className="native-field py-1.5"
                                            >
                                                {donors.map((c) => (
                                                    <option
                                                        key={c.id}
                                                        value={c.id}
                                                    >
                                                        {t(
                                                            'pages.consumer.copy_option',
                                                            {
                                                                name: c.name,
                                                                count: c
                                                                    .prefixes
                                                                    .length,
                                                            },
                                                        )}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => {
                                                const donor = donors.find(
                                                    (c) =>
                                                        String(c.id) ===
                                                        donorId,
                                                );

                                                if (donor) {
                                                    form.setData('prefixes', [
                                                        ...donor.prefixes,
                                                    ]);
                                                    setCopiedFrom(donor.name);
                                                }
                                            }}
                                        >
                                            <Copy aria-hidden="true" />
                                            {t('pages.consumer.copy_apply')}
                                        </Button>
                                        <span
                                            role="status"
                                            className="text-muted-foreground"
                                        >
                                            {copiedFrom &&
                                                t('pages.consumer.copy_done', {
                                                    name: copiedFrom,
                                                })}
                                        </span>
                                    </div>
                                )}
                                <UsageSearch
                                    apiSlug={api.slug}
                                    selected={form.data.prefixes}
                                    onChange={(next) =>
                                        form.setData('prefixes', next)
                                    }
                                />
                                <UsageTree
                                    apiSlug={api.slug}
                                    roots={roots}
                                    selected={form.data.prefixes}
                                    onChange={(next) =>
                                        form.setData('prefixes', next)
                                    }
                                />
                                <UsageImport
                                    params={params}
                                    maxLines={maxPrefixes}
                                    // Funktional, weil die Antwort erst nach weiteren Klicks im Baum eintreffen kann
                                    onImport={(resolved, mode) =>
                                        form.setData((data) => ({
                                            ...data,
                                            prefixes: mergeImported(
                                                data.prefixes,
                                                resolved,
                                                mode,
                                            ),
                                        }))
                                    }
                                />
                            </>
                        )}
                        {[...new Set(prefixErrors)].map((message) => (
                            <InputError key={message} message={message} />
                        ))}
                        <UsageExport params={params} text={usageExport} />
                        <UsageConfirm
                            params={params}
                            confirmation={usageConfirmation}
                            disabled={form.isDirty}
                        />
                    </section>

                    <div className="flex flex-wrap items-center gap-3">
                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? t('common.saving')
                                : t('pages.consumer.save')}
                        </Button>
                        {latestComparisonId !== null && (
                            <Button asChild variant="outline">
                                <Link
                                    href={impact({
                                        api: api.slug,
                                        comparison: latestComparisonId,
                                    })}
                                >
                                    <Grid3x3 aria-hidden="true" />
                                    {t('pages.consumer.to_impact')}
                                </Link>
                            </Button>
                        )}
                        {form.isDirty && (
                            <span className="text-sm text-muted-foreground">
                                {t('pages.consumer.unsaved')}
                            </span>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}

ConsumerEdit.layout = (props: Props) => ({
    breadcrumbs: breadcrumbsCl(props.api, undefined, props.consumer.name),
});

/** Verwaiste Präfixe, die im Formular noch ausgewählt sind (nach „Entfernen“ verschwinden sie sofort). */
function visibleOrphans(orphans: string[], selected: string[]): string[] {
    return orphans.filter((prefix) => selected.includes(prefix));
}
