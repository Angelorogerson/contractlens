import { FileUp } from 'lucide-react';
import { useState } from 'react';
import type { DragEvent } from 'react';
import { t } from '@/i18n';
import { cn } from '@/lib/utils';

/**
 * Drag & Drop und ein sichtbares, tastaturbedienbares Dateifeld (10.4.5).
 */
export function Dropzone({
    id,
    file,
    onFile,
    describedBy,
    invalid,
}: {
    id: string;
    file: File | null;
    onFile: (file: File | null) => void;
    describedBy?: string;
    invalid?: boolean;
}) {
    const [over, setOver] = useState(false);

    const onDrop = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault();
        setOver(false);
        onFile(event.dataTransfer.files.item(0));
    };

    return (
        <div
            onDragOver={(event) => {
                event.preventDefault();
                setOver(true);
            }}
            onDragLeave={() => setOver(false)}
            onDrop={onDrop}
            className={cn(
                'flex flex-col items-start gap-2 rounded-lg border-2 border-dashed p-6 transition-colors duration-150',
                over && 'border-primary bg-primary/5',
                invalid && 'border-destructive',
            )}
        >
            <FileUp
                className="size-6 text-muted-foreground"
                aria-hidden="true"
            />
            <p className="text-sm text-muted-foreground">
                {t('components.dropzone.hint')}
            </p>
            <label htmlFor={id} className="text-sm font-medium">
                {t('components.dropzone.label')}
            </label>
            <input
                id={id}
                type="file"
                accept=".json,.yaml,.yml"
                aria-describedby={describedBy}
                aria-invalid={invalid || undefined}
                onChange={(event) =>
                    onFile(event.target.files?.item(0) ?? null)
                }
                className="text-sm file:mr-3 file:rounded-md file:border file:bg-background file:px-3 file:py-1.5 file:text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
            {file && (
                <p className="font-mono text-xs">
                    {t('components.dropzone.selected', { name: file.name })}
                </p>
            )}
        </div>
    );
}
