import { locale, switchLocale, t } from '@/i18n';
import type { Locale } from '@/i18n';
import { cn } from '@/lib/utils';

const LANGUAGES: { value: Locale; label: string; name: string }[] = [
    { value: 'de', label: 'DE', name: 'Deutsch' },
    { value: 'en', label: 'EN', name: 'English' },
];

/** Sprachumschalter: merkt die Wahl im Cookie und lädt die Seite in der neuen Sprache. */
export function LanguageSwitcher({ className }: { className?: string }) {
    return (
        <div
            role="group"
            aria-label={t('language')}
            className={cn('flex shrink-0 rounded-md border p-0.5', className)}
        >
            {LANGUAGES.map(({ value, label, name }) => (
                <button
                    key={value}
                    type="button"
                    lang={value}
                    aria-label={`${label} – ${name}`}
                    aria-pressed={value === locale}
                    onClick={() => value !== locale && switchLocale(value)}
                    className={cn(
                        'min-h-6 min-w-8 rounded-sm px-2 py-0.5 text-xs font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                        value === locale
                            ? 'bg-secondary text-secondary-foreground'
                            : 'text-muted-foreground hover:text-foreground',
                    )}
                >
                    {label}
                </button>
            ))}
        </div>
    );
}
