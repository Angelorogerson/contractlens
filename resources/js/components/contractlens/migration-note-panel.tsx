import { Sparkles } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { t } from '@/i18n';
import type { ChangeItem, MigrationNote } from '@/types/contractlens';

const FALLBACK_MODEL = 'fallback-templates';
/** Ohne Sprachmodell erzeugt: Standardtexte aus festen Vorlagen (Fake-Treiber oder Rückfall). */
const TEMPLATE_MODELS = new Set([FALLBACK_MODEL, 'fake']);

/** Anzeige eines Migrationshinweises mit Herkunft (O-05). Fakten kommen aus der Engine, nicht aus der KI. */
export function MigrationNotePanel({
    consumerName,
    note,
    changes,
}: {
    consumerName: string;
    note: MigrationNote | null;
    changes: ChangeItem[];
}) {
    const byId = new Map(changes.map((c) => [c.id, c]));

    return (
        <section className="flex flex-col gap-3 panel p-4">
            <h3 className="inline-flex items-center gap-2 font-semibold">
                <Sparkles aria-hidden="true" className="size-4" />
                {t('pages.impact.note.title', { name: consumerName })}
            </h3>

            {note === null ? (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('pages.impact.note.pending')}
                </p>
            ) : (
                <>
                    <p role="status" className="sr-only">
                        {t('pages.impact.note.ready', { name: consumerName })}
                    </p>
                    {note.model === FALLBACK_MODEL && (
                        <Alert>
                            <AlertDescription>
                                {t('pages.impact.note.fallback')}
                            </AlertDescription>
                        </Alert>
                    )}
                    {!TEMPLATE_MODELS.has(note.model) && (
                        <p className="w-fit rounded-md border border-amber-300 bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
                            {t('pages.impact.note.ai_badge')}
                        </p>
                    )}
                    <p className="text-sm">{note.content.summary}</p>
                    <ol className="flex list-decimal flex-col gap-2 pl-5 text-sm">
                        {note.content.steps.map((step, i) => {
                            const change = byId.get(step.change_id);

                            return (
                                <li key={`${step.change_id}-${i}`}>
                                    {change && (
                                        <span className="block font-mono text-xs break-all text-muted-foreground">
                                            {change.display_location}
                                        </span>
                                    )}
                                    {step.action}
                                    {step.example && (
                                        <pre
                                            tabIndex={0}
                                            className="mt-1 overflow-x-auto rounded-md bg-muted p-2 font-mono text-xs"
                                        >
                                            {step.example}
                                        </pre>
                                    )}
                                </li>
                            );
                        })}
                    </ol>
                    <p className="text-xs text-muted-foreground">
                        {TEMPLATE_MODELS.has(note.model)
                            ? t('pages.impact.note.origin_templates')
                            : t('pages.impact.note.origin', {
                                  model: note.model,
                              })}
                    </p>
                </>
            )}
        </section>
    );
}
