import { Form, Head, usePage } from '@inertiajs/react';
import { Download } from 'lucide-react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { exportMethod } from '@/routes/settings';
import type { Auth } from '@/types';
import { t } from '@/i18n';

type PageProps = {
    auth: Auth;
};

// E-04 / AB-5: E-Mail-Verifizierung ist aus, deshalb kein Hinweis „unverifiziert“.
export default function Profile() {
    const { auth } = usePage<PageProps>().props;
    // Öffentliche Demo: Kontodaten sind gesperrt, das Konto wird automatisch gelöscht
    const isDemo = Boolean(auth.user.demo_expires_at);

    return (
        <>
            <Head title={t('settings.profile.head')} />

            <h1 className="sr-only">{t('settings.profile.head')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('settings.profile.title')}
                    description={t('settings.profile.description')}
                />

                {isDemo ? (
                    <p className="text-sm text-muted-foreground">
                        {t('demo.settings_locked')}
                    </p>
                ) : (
                    <Form
                        {...ProfileController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">
                                        {t('auth.name')}
                                    </Label>

                                    <Input
                                        id="name"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.name}
                                        name="name"
                                        required
                                        autoComplete="name"
                                        placeholder={t('auth.name_placeholder')}
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        {t('auth.email')}
                                    </Label>

                                    <Input
                                        id="email"
                                        type="email"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.email}
                                        name="email"
                                        required
                                        autoComplete="username"
                                        placeholder={t('auth.email')}
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.email}
                                    />
                                </div>

                                <div className="flex items-center gap-4">
                                    <Button
                                        disabled={processing}
                                        data-test="update-profile-button"
                                    >
                                        {t('settings.profile.save')}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                )}
            </div>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('settings.export.title')}
                    description={t('settings.export.description')}
                />
                {/* normaler Link mit download, kein Inertia-Visit (S-32) */}
                <Button asChild variant="outline">
                    <a href={exportMethod.url()} download>
                        <Download aria-hidden="true" />
                        {t('settings.export.button')}
                    </a>
                </Button>
            </div>

            {!isDemo && <DeleteUser />}
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: t('settings.profile.head'),
            href: edit(),
        },
    ],
};
