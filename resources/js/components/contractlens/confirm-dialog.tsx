import { useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { t } from '@/i18n';

/** Destruktive Aktionen nur über diesen Dialog (UI-6). Escape schließt, der Fokus bleibt im Dialog. */
export function ConfirmDialog({
    trigger,
    title,
    description,
    confirmLabel,
    onConfirm,
    processing = false,
}: {
    trigger: ReactNode;
    title?: string;
    description: string;
    confirmLabel: string;
    /** `done` gibt den Bestätigen-Button wieder frei (z. B. in `onFinish`, falls der Request scheitert). */
    onConfirm: (done: () => void) => void;
    processing?: boolean;
}) {
    // Nach dem ersten Klick gesperrt, damit ein Doppelklick nicht zweimal löscht; Schließen gibt wieder frei.
    const [confirmed, setConfirmed] = useState(false);

    return (
        <Dialog onOpenChange={(open) => !open && setConfirmed(false)}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogTitle>
                    {title ?? t('components.confirm.title')}
                </DialogTitle>
                <DialogDescription>{description}</DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button type="button" variant="secondary">
                            {t('common.cancel')}
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={processing || confirmed}
                        onClick={() => {
                            setConfirmed(true);
                            onConfirm(() => setConfirmed(false));
                        }}
                    >
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
