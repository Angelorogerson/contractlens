import { Head, router, useForm, usePage } from '@inertiajs/react';
import { RotateCw, TriangleAlert } from 'lucide-react';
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
import { destroy, rotate, store } from '@/routes/settings/tokens';

type Token = {
    id: number;
    name: string;
    api: { name: string; slug: string };
    ci_url: string | null;
    created_at: string | null;
    last_used_at: string | null;
    revoked_at: string | null;
    expires_at: string | null;
    expired: boolean;
    expiring_soon: boolean;
};

// Funktion 11: wählbare Laufzeiten (Standard 90 Tage)
const EXPIRY_OPTIONS = ['30', '90', '180', 'never'] as const;

/** Status als Text + Icon (nicht nur Farbe): widerrufen, abgelaufen, läuft bald ab, aktiv. */
function TokenStatus({ token }: { token: Token }) {
    if (token.revoked_at) {
        return <>{t('settings.tokens.revoked')}</>;
    }

    if (token.expired) {
        return (
            <span className="inline-flex items-center gap-1 font-medium text-severity-breaking">
                <TriangleAlert aria-hidden="true" className="size-3.5" />
                {t('settings.tokens.expiry.expired')}
            </span>
        );
    }

    if (token.expiring_soon) {
        return (
            <span className="inline-flex items-center gap-1 font-medium text-severity-potential">
                <TriangleAlert aria-hidden="true" className="size-3.5" />
                {t('settings.tokens.expiry.expiring_soon')}
            </span>
        );
    }

    return <>{t('settings.tokens.active')}</>;
}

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
        expires_in: '90',
    });
    const expiringSoon = tokens.some(
        (token) => !token.revoked_at && token.expiring_soon,
    );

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

                {expiringSoon && (
                    <Alert>
                        <TriangleAlert aria-hidden="true" />
                        <AlertTitle>
                            {t('settings.tokens.expiry.expiring_soon')}
                        </AlertTitle>
                        <AlertDescription>
                            {t('settings.tokens.expiry.expiring_hint')}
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
                                className="native-field"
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
                        <div className="grid gap-2">
                            <Label htmlFor="expires_in">
                                {t('settings.tokens.expiry.label')}
                            </Label>
                            <select
                                id="expires_in"
                                value={form.data.expires_in}
                                onChange={(e) =>
                                    form.setData('expires_in', e.target.value)
                                }
                                aria-describedby={
                                    form.data.expires_in === 'never'
                                        ? 'expires-never-hint'
                                        : undefined
                                }
                                className="native-field"
                            >
                                {EXPIRY_OPTIONS.map((option) => (
                                    <option key={option} value={option}>
                                        {t(
                                            `settings.tokens.expiry.option_${option}`,
                                        )}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.expires_in} />
                        </div>
                        <Button type="submit" disabled={form.processing}>
                            {t('settings.tokens.create')}
                        </Button>
                    </form>
                )}

                {apis.length > 0 && form.data.expires_in === 'never' && (
                    <p
                        id="expires-never-hint"
                        className="text-sm text-muted-foreground"
                    >
                        {t('settings.tokens.expiry.never_warning')}
                    </p>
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
                                        {t('settings.tokens.expiry.column')}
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
                                            {token.expires_at === null
                                                ? t(
                                                      'settings.tokens.expiry.never',
                                                  )
                                                : date(token.expires_at)}
                                        </td>
                                        <td className="p-2">
                                            <TokenStatus token={token} />
                                        </td>
                                        <td className="p-2 text-right whitespace-nowrap">
                                            {!token.revoked_at &&
                                                !token.expired && (
                                                    <ConfirmDialog
                                                        trigger={
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                className="mr-2"
                                                            >
                                                                <RotateCw aria-hidden="true" />
                                                                {t(
                                                                    'settings.tokens.expiry.rotate',
                                                                )}
                                                            </Button>
                                                        }
                                                        title={t(
                                                            'settings.tokens.expiry.rotate_title',
                                                        )}
                                                        description={t(
                                                            'settings.tokens.expiry.rotate_confirm',
                                                            {
                                                                name: token.name,
                                                            },
                                                        )}
                                                        confirmLabel={t(
                                                            'settings.tokens.expiry.rotate',
                                                        )}
                                                        onConfirm={(done) =>
                                                            router.post(
                                                                rotate.url(
                                                                    token.id,
                                                                ),
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                    onFinish:
                                                                        done,
                                                                },
                                                            )
                                                        }
                                                    />
                                                )}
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
