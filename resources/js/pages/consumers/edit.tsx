import { Head, Link, router, useForm } from '@inertiajs/react';
import { Grid3x3, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { breadcrumbsCl } from '@/components/contractlens/breadcrumbs-cl';
import { ConfirmDialog } from '@/components/contractlens/confirm-dialog';
import { EmptyState } from '@/components/contractlens/empty-state';
import { UsageSearch, UsageTree } from '@/components/contractlens/usage-tree';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/i18n';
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
};

/** Consumer bearbeiten: Name, Kontakt und Nutzung per Baum (10.4.7). */
export default function ConsumerEdit({
    api,
    consumer,
    prefixes,
    version,
    roots,
    latestComparisonId,
}: Props) {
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
            <div className="mx-auto flex w-full max-w-[1200px] flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold">
                        {t('pages.consumer.title')}
                    </h1>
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
                            </>
                        )}
                        {[...new Set(prefixErrors)].map((message) => (
                            <InputError key={message} message={message} />
                        ))}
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
