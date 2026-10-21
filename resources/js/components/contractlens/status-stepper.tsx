import { Check, Circle, CircleDot, CircleX, Minus } from 'lucide-react';
import { t } from '@/i18n';
import { cn } from '@/lib/utils';
import type { ComparisonStatus, VersionStatus } from '@/types/contractlens';

type StepState = 'done' | 'active' | 'error' | 'waiting' | 'skipped';

const icons = {
    done: Check,
    active: CircleDot,
    error: CircleX,
    waiting: Circle,
    skipped: Minus,
} as const;

/**
 * Drei Stufen „hochgeladen → geparst → verglichen“ (10.4.4). Kombiniert Versions- und Vergleichsstatus (W-12).
 */
export function StatusStepper({
    versionStatus,
    comparisonStatus,
    isFirst,
}: {
    versionStatus: VersionStatus;
    comparisonStatus: ComparisonStatus | null;
    isFirst: boolean;
}) {
    const parsed: StepState =
        versionStatus === 'parsed'
            ? 'done'
            : versionStatus === 'failed'
              ? 'error'
              : 'active';

    let compared: StepState;

    if (comparisonStatus === 'done') {
        compared = 'done';
    } else if (comparisonStatus === 'failed') {
        compared = 'error';
    } else if (comparisonStatus !== null) {
        compared = 'active';
    } else if (isFirst && versionStatus === 'parsed') {
        compared = 'skipped';
    } else {
        compared = 'waiting';
    }

    const steps: { key: string; label: string; state: StepState }[] = [
        { key: 'uploaded', label: t('stepper.uploaded'), state: 'done' },
        { key: 'parsed', label: t('stepper.parsed'), state: parsed },
        {
            key: 'compared',
            label:
                compared === 'skipped'
                    ? t('stepper.not_needed')
                    : t('stepper.compared'),
            state: compared,
        },
    ];

    return (
        <ol
            aria-label={t('stepper.label')}
            className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs"
        >
            {steps.map((step) => {
                const Icon = icons[step.state];

                return (
                    <li
                        key={step.key}
                        aria-current={
                            step.state === 'active' ? 'step' : undefined
                        }
                        className={cn(
                            'inline-flex items-center gap-1',
                            step.state === 'done' && 'text-severity-compatible',
                            step.state === 'error' && 'text-severity-breaking',
                            step.state === 'active' &&
                                'font-semibold text-primary',
                            (step.state === 'waiting' ||
                                step.state === 'skipped') &&
                                'text-muted-foreground',
                        )}
                    >
                        <Icon className="size-3.5" aria-hidden="true" />
                        <span>{step.label}</span>
                        <span className="sr-only">
                            ({t(`stepper.state.${step.state}`)})
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
