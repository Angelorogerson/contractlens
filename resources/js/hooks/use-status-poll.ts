import { usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export type StatusPollState = 'idle' | 'polling' | 'stalled' | 'error';

/**
 * Fragt Teil-Props ab, solange `active` gilt (Jobs im Queue-Worker).
 * - `mode: 'rest'`: ein langsamer Server stapelt keine Anfragen.
 * - Serverfehler oder Netzwerkfehler stoppen das Polling statt alle 2 s ein Fehler-Modal zu zeigen.
 * - Nach `maxMs` ohne Ergebnis wird gestoppt (`stalled`); `retry()` startet erneut.
 */
export function useStatusPoll(
    active: boolean,
    only: string[],
    { intervalMs = 2000, maxMs = 180_000 } = {},
) {
    const [state, setState] = useState<StatusPollState>('idle');
    const [startedAt, setStartedAt] = useState<number | null>(null);

    const { start, stop } = usePoll(
        intervalMs,
        {
            only,
            onHttpException: () => {
                setState('error');

                return false;
            },
            onNetworkError: () => {
                setState('error');

                return false;
            },
        },
        { autoStart: false, mode: 'rest' },
    );

    // Startzeit merken, sobald etwas in Arbeit ist; zurücksetzen, wenn es fertig ist
    useEffect(() => {
        if (active) {
            setStartedAt((s) => s ?? Date.now());
            setState((s) => (s === 'idle' ? 'polling' : s));
        } else {
            setStartedAt(null);
            setState('idle');
        }
    }, [active]);

    useEffect(() => {
        if (state !== 'polling') {
            stop();

            return;
        }

        start();
        const remaining = Math.max(
            0,
            (startedAt ?? Date.now()) + maxMs - Date.now(),
        );
        const timer = window.setTimeout(() => setState('stalled'), remaining);

        return () => {
            window.clearTimeout(timer);
            stop();
        };
    }, [state, startedAt, maxMs, start, stop]);

    const retry = () => {
        setStartedAt(Date.now());
        setState('polling');
    };

    return { state, retry };
}
