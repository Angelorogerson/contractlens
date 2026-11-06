import { t } from '@/i18n';

/** K16: wählbare Gültigkeit einer Signatur-Akzeptanz (Server: CarriedAcceptanceService::EXPIRY_OPTIONS). */
export const EXPIRY_OPTIONS = ['30', '90', 'never'] as const;
export type Expiry = (typeof EXPIRY_OPTIONS)[number];
export const DEFAULT_EXPIRY: Expiry = '90';

export function expiryLabel(option: Expiry): string {
    return t(`pages.acceptances.expiry_${option}`);
}

const formatDate = (iso: string) =>
    new Intl.DateTimeFormat('de-DE', { dateStyle: 'medium' }).format(
        new Date(iso),
    );

/** „bis 3. Feb. 2027“ oder „ohne Ablauf“. */
export function expiryText(expiresAt: string | null): string {
    return expiresAt === null
        ? t('pages.acceptances.never')
        : t('pages.acceptances.until', { date: formatDate(expiresAt) });
}

/** Tooltip der Kennzeichnung „Übernommen“ in der Diff-Ansicht. */
export function carriedHint(expiresAt: string | null): string {
    return expiresAt === null
        ? t('pages.acceptances.badge_never')
        : t('pages.acceptances.badge_until', { date: formatDate(expiresAt) });
}
