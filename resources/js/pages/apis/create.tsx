import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/i18n';
import { dashboard } from '@/routes';
import { create, store } from '@/routes/apis';

/** API anlegen: Name und Beschreibung (10.4.3). */
export default function ApiCreate() {
    const form = useForm({ name: '', description: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(store.url());
    };

    return (
        <>
            <Head title={t('pages.api_create.title')} />
            <div className="mx-auto flex w-full max-w-[1200px] flex-col gap-6 p-4">
                <h1 className="text-2xl font-semibold">
                    {t('pages.api_create.title')}
                </h1>
                <form
                    onSubmit={submit}
                    className="flex max-w-xl flex-col gap-5"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="name">
                            {t('pages.api_create.name')}
                        </Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            maxLength={100}
                            autoFocus
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            aria-invalid={form.errors.name ? true : undefined}
                            aria-describedby={
                                form.errors.name ? 'name-error' : undefined
                            }
                        />
                        <InputError
                            id="name-error"
                            message={form.errors.name}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="description">
                            {t('pages.api_create.description')}
                        </Label>
                        <textarea
                            id="description"
                            name="description"
                            rows={4}
                            maxLength={1000}
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        />
                        <InputError message={form.errors.description} />
                    </div>
                    <div className="flex gap-3">
                        <Button type="submit" disabled={form.processing}>
                            {t('pages.api_create.submit')}
                        </Button>
                        <Button asChild variant="outline">
                            <Link href={dashboard()}>{t('common.cancel')}</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

ApiCreate.layout = {
    breadcrumbs: [
        { title: t('pages.dashboard.title'), href: dashboard() },
        { title: t('pages.api_create.title'), href: create() },
    ],
};
