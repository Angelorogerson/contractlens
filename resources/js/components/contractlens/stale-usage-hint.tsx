import { Link, usePage } from '@inertiajs/react';
import { History } from 'lucide-react';
import { Fragment } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { t } from '@/i18n';
import { edit as consumerEdit } from '@/routes/apis/consumers';

type StaleUsage = {
    stale_days: number;
    consumers: { id: number; name: string; age_days: number | null }[];
};

/**
 * F9: Nutzung, die lange nicht bestätigt wurde, macht „freigeben“ unsicher. Nur ein Hinweis –
 * das Urteil bleibt unverändert. Liest `api` und `staleUsage` aus den Seiten-Props von Diff und Impact.
 */
export function StaleUsageHint() {
    const { api, staleUsage } = usePage<{
        api: { slug: string };
        staleUsage?: StaleUsage;
    }>().props;

    if (!staleUsage || staleUsage.consumers.length === 0) {
        return null;
    }

    return (
        <Alert>
            <History aria-hidden="true" />
            <AlertDescription>
                <span>
                    {t('pages.usage_list.stale.hint', {
                        days: staleUsage.stale_days,
                    })}{' '}
                    {staleUsage.consumers.map((consumer, i) => (
                        <Fragment key={consumer.id}>
                            {i > 0 && ', '}
                            <Link
                                href={consumerEdit({
                                    api: api.slug,
                                    consumer: consumer.id,
                                })}
                                className="rounded-sm font-medium underline underline-offset-4 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                {consumer.age_days === null
                                    ? t('pages.usage_list.stale.item_never', {
                                          name: consumer.name,
                                      })
                                    : t('pages.usage_list.stale.item_days', {
                                          name: consumer.name,
                                          days: consumer.age_days,
                                      })}
                            </Link>
                        </Fragment>
                    ))}
                </span>
            </AlertDescription>
        </Alert>
    );
}
