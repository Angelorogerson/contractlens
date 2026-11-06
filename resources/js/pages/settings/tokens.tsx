import { Head, router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CiSnippet } from '@/components/contractlens/ci-snippet';
import { ConfirmDialog } from '@/components/contractlens/confirm-dialog';
import { CopyButton } from '@/components/contractlens/copy-button';
import { EmptyState } from '@/components/contractlens/empty-state';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/i18n';
import { create as apiCreate } from '@/routes/apis';
import { tokens as tokensIndex } from '@/routes/settings';
import { destroy, store } from '@/routes/settings/tokens';

type Token = {
    id: number;
    name: string;
    api: { name: string; slug: string };
    ci_url: string | null;
    created_at: string | null;
    last_used_at: string | null;
    revoked_at: string | null;
};

type Props = { tokens: Token[]; apis: { id: number; name: string }[] };

const date = (iso: string | null) =>
    iso === null
        ? t('common.none')
        : new Intl.DateTimeFormat('de-DE', {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(iso));

/** CI-Tokens je API (O-01): Klartext nur einmal nach dem Erzeugen sichtbar. */
export default function Tokens({ tokens, apis }: Props) {
    const { flash } = usePage();
    const newToken = typeof flash.newToken === 'string' ? flash.newToken : null;
    const form = useForm({
        api_id: apis[0] ? String(apis[0].id) : '',
        name: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => form.reset('name'),
        });
    };

    return (
        <>
            <Head title={t('settings.tokens.title')} />
            <h1 className="sr-only">{t('settings.tokens.title')}</h1>
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('settings.tokens.title')}
                    description={t('settings.tokens.description')}
                />

                {newToken && (
                    <Alert>
                        <AlertTitle>
                            {t('settings.tokens.new_title')}
                        </AlertTitle>
                        <AlertDescription className="flex flex-col gap-2">
                            <code className="font-mono text-sm break-all">
                                {newToken}
                            </code>
                            <div className="flex items-center gap-3">
                                <CopyButton value={newToken} />
                                <span>{t('settings.tokens.only_now')}</span>
                            </div>
                        </AlertDescription>
                    </Alert>
                )}

                {newToken && tokens[0]?.ci_url && (
                    <CiSnippet url={tokens[0].ci_url} />
                )}

                {apis.length === 0 ? (
                    <EmptyState
                        title={t('settings.tokens.no_apis')}
                        action={{
                            label: t('pages.dashboard.empty.action'),
                            href: apiCreate(),
                        }}
                    />
                ) : (
                    <form
                        onSubmit={submit}
                        className="flex flex-col gap-3 md:flex-row md:items-end"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="api_id">
                                {t('settings.tokens.api')}
                            </Label>
                            <select
                                id="api_id"
                                value={form.data.api_id}
                                onChange={(e) =>
                                    form.setData('api_id', e.target.value)
                                }
                                className="rounded-md border border-input bg-background px-2 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                {apis.map((api) => (
                                    <option key={api.id} value={api.id}>
                                        {api.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.api_id} />
                        </div>
                        <div className="grid flex-1 gap-2">
                            <Label htmlFor="token-name">
                                {t('settings.tokens.name')}
                            </Label>
                            <Input
                                id="token-name"
                                required
                                maxLength={100}
                                placeholder={t(
                                    'settings.tokens.name_placeholder',
                                )}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            <InputError message={form.errors.name} />
                        </div>
                        <Button type="submit" disabled={form.processing}>
                            {t('settings.tokens.create')}
                        </Button>
                    </form>
                )}

                {tokens.length > 0 && (
                    <div
                        role="region"
                        aria-label={t('settings.tokens.title')}
                        tabIndex={0}
                        className="overflow-x-auto"
                    >
                        <table className="w-full text-left text-sm">
                            <caption className="sr-only">
                                {t('settings.tokens.title')}
                            </caption>
                            <thead className="border-b text-muted-foreground">
                                <tr>
                                    <th scope="col" className="p-2 font-medium">
                                        {t('settings.tokens.name')}
                                    </th>
                                    <th scope="col" className="p-2 font-medium">
                                        {t('settings.tokens.api')}
                                    </th>
                                    <th scope="col" className="p-2 font-medium">
                                        {t('settings.tokens.created')}
                                    </th>
                                    <th scope="col" className="p-2 font-medium">
                                        {t('settings.tokens.last_used')}
                                    </th>
                                    <th scope="col" className="p-2 font-medium">
                                        {t('settings.tokens.status')}
                                    </th>
                                    <th scope="col" className="p-2 font-medium">
                                        <span className="sr-only">
                                            {t(
                                                'pages.api.consumer_table.actions',
                                            )}
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {tokens.map((token) => (
                                    <tr key={token.id} className="border-b">
                                        <th
                                            scope="row"
                                            className="p-2 font-medium"
                                        >
                                            {token.name}
                                        </th>
                                        <td className="p-2">
                                            {token.api.name}
                                        </td>
                                        <td className="p-2">
                                            {date(token.created_at)}
                                        </td>
                                        <td className="p-2">
                                            {date(token.last_used_at)}
                                        </td>
                                        <td className="p-2">
                                            {token.revoked_at
                                                ? t('settings.tokens.revoked')
                                                : t('settings.tokens.active')}
                                        </td>
                                        <td className="p-2 text-right">
                                            {!token.revoked_at && (
                                                <ConfirmDialog
                                                    trigger={
                                                        <Button
                                                            variant="destructive"
                                                            size="sm"
                                                        >
                                                            {t(
                                                                'settings.tokens.revoke',
                                                            )}
                                                        </Button>
                                                    }
                                                    description={t(
                                                        'settings.tokens.revoke_confirm',
                                                        { name: token.name },
                                                    )}
                                                    confirmLabel={t(
                                                        'settings.tokens.revoke',
                                                    )}
                                                    onConfirm={(done) =>
                                                        router.delete(
                                                            destroy.url(
                                                                token.id,
                                                            ),
                                                            {
                                                                preserveScroll: true,
                                                                onFinish: done,
                                                            },
                                                        )
                                                    }
                                                />
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

Tokens.layout = {
    breadcrumbs: [{ title: t('settings.tokens.title'), href: tokensIndex() }],
};
