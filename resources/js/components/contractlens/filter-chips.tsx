import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Mehrfachauswahl als Umschalt-Buttons mit aria-pressed (10.4.6). */
export function FilterChips<T extends string>({
    label,
    options,
    selected,
    onToggle,
}: {
    label: string;
    options: { value: T; label: string; icon?: LucideIcon; count?: number }[];
    selected: T[];
    onToggle: (value: T) => void;
}) {
    return (
        <div role="group" aria-label={label} className="flex flex-wrap gap-2">
            {options.map((option) => {
                const pressed = selected.includes(option.value);
                const Icon = option.icon;

                return (
                    <button
                        key={option.value}
                        type="button"
                        aria-pressed={pressed}
                        onClick={() => onToggle(option.value)}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                            pressed
                                ? 'border-primary bg-primary/10 font-medium'
                                : 'text-muted-foreground',
                        )}
                    >
                        {Icon && <Icon className="size-4" aria-hidden="true" />}
                        {option.label}
                        {option.count !== undefined && (
                            <span className="text-xs">({option.count})</span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
