import { Sparkles } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { t } from '@/i18n';
import type { ChangeItem, MigrationNote } from '@/types/contractlens';

const FALLBACK_MODEL = 'fallback-templates';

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
        <section
            aria-live="polite"
            className="flex flex-col gap-3 rounded-lg border p-4"
        >
            <h3 className="inline-flex items-center gap-2 font-semibold">
                <Sparkles aria-hidden="true" className="size-4" />
                {t('pages.impact.note.title', { name: consumerName })}
            </h3>

            {note === null ? (
                <p className="text-sm text-muted-foreground">
                    {t('pages.impact.note.pending')}
                </p>
            ) : (
                <>
                    {note.model === FALLBACK_MODEL && (
                        <Alert>
                            <AlertDescription>
                                {t('pages.impact.note.fallback')}
                            </AlertDescription>
                        </Alert>
                    )}
                    <p className="text-sm">{note.content.summary}</p>
                    <ol className="flex list-decimal flex-col gap-2 pl-5 text-sm">
                        {note.content.steps.map((step) => {
                            const change = byId.get(step.change_id);

                            return (
                                <li key={step.change_id}>
                                    {change && (
                                        <span className="block font-mono text-xs break-all text-muted-foreground">
                                            {change.display_location}
                                        </span>
                                    )}
                                    {step.action}
                                    {step.example && (
                                        <pre className="mt-1 overflow-x-auto rounded-md bg-muted p-2 font-mono text-xs">
                                            {step.example}
                                        </pre>
                                    )}
                                </li>
                            );
                        })}
                    </ol>
                    <p className="text-xs text-muted-foreground">
                        {t('pages.impact.note.origin', { model: note.model })}
                    </p>
                </>
            )}
        </section>
    );
}
