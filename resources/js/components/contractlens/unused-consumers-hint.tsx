import { Link } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { Fragment } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { t } from '@/i18n';
import { edit as consumerEdit } from '@/routes/apis/consumers';

/**
 * F5: Ein Consumer ohne erfasste Nutzung kann nie „betroffen“ sein – das Urteil wirkt dann
 * sicherer, als es ist. Der Hinweis nennt die Consumer und führt direkt zur Nutzungspflege.
 */
export function UnusedConsumersHint({
    api,
    consumers,
}: {
    api: string;
    consumers: { id: number; name: string; usage_count: number }[];
}) {
    const unused = consumers.filter((c) => c.usage_count === 0);

    if (unused.length === 0) {
        return null;
    }

    return (
        <Alert>
            <Info aria-hidden="true" />
            <AlertDescription>
                <span>
                    {t('pages.comparison.unused_consumers')}{' '}
                    {unused.map((consumer, i) => (
                        <Fragment key={consumer.id}>
                            {i > 0 && ', '}
                            <Link
                                href={consumerEdit({
                                    api,
                                    consumer: consumer.id,
                                })}
                                className="rounded-sm font-medium underline underline-offset-4 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                {consumer.name}
                            </Link>
                        </Fragment>
                    ))}
                </span>
            </AlertDescription>
        </Alert>
    );
}
