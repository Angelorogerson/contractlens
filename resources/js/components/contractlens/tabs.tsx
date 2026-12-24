import { useRef } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * Schlanke Tabs nach ARIA-Muster (tablist/tab/tabpanel, Pfeiltasten, Pos1/Ende).
 * Das Kit liefert keine Tabs-Komponente; eine neue Abhängigkeit wäre freigabepflichtig (AB-11).
 */
export function Tabs<T extends string>({
    label,
    tabs,
    active,
    onChange,
    children,
}: {
    label: string;
    tabs: { value: T; label: string }[];
    active: T;
    onChange: (value: T) => void;
    children: ReactNode;
}) {
    const refs = useRef<(HTMLButtonElement | null)[]>([]);

    const onKeyDown = (event: KeyboardEvent, index: number) => {
        const last = tabs.length - 1;
        const next = {
            ArrowRight: index === last ? 0 : index + 1,
            ArrowLeft: index === 0 ? last : index - 1,
            Home: 0,
            End: last,
        }[event.key];

        if (next === undefined) {
            return;
        }

        event.preventDefault();
        onChange(tabs[next].value);
        refs.current[next]?.focus();
    };

    return (
        <div className="flex flex-col gap-4">
            <div
                role="tablist"
                aria-label={label}
                className="flex gap-1 overflow-x-auto overflow-y-hidden border-b"
            >
                {tabs.map((tab, index) => {
                    const selected = tab.value === active;

                    return (
                        <button
                            key={tab.value}
                            ref={(el) => {
                                refs.current[index] = el;
                            }}
                            type="button"
                            role="tab"
                            id={`tab-${tab.value}`}
                            aria-selected={selected}
                            aria-controls={`panel-${tab.value}`}
                            tabIndex={selected ? 0 : -1}
                            onClick={() => onChange(tab.value)}
                            onKeyDown={(e) => onKeyDown(e, index)}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm whitespace-nowrap focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset',
                                selected
                                    ? 'border-primary font-medium'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {tab.label}
                        </button>
                    );
                })}
            </div>
            <div
                role="tabpanel"
                id={`panel-${active}`}
                aria-labelledby={`tab-${active}`}
                tabIndex={0}
                className="rounded-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                {children}
            </div>
        </div>
    );
}
