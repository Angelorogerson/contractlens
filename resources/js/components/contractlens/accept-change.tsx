import { router, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ExpirySelect } from '@/components/contractlens/carried-acceptances';
import { ConfirmDialog } from '@/components/contractlens/confirm-dialog';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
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
import { Label } from '@/components/ui/label';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { t } from '@/i18n';
import { DEFAULT_EXPIRY } from '@/lib/acceptance-expiry';
import type { Expiry } from '@/lib/acceptance-expiry';
import { accept, unaccept } from '@/routes/apis/changes';
import type { Features } from '@/types/contractlens';

type Target = { api: string; comparison: number; change: number };

/** Badge „Akzeptiert“, Begründung im Tooltip (O-04). */
export function AcceptedBadge({ reason }: { reason: string | null }) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span>
                    <Badge variant="secondary">
                        <CheckCircle2 aria-hidden="true" />
                        {t('pages.comparison.accepted')}
                    </Badge>
                </span>
            </TooltipTrigger>
            {reason && <TooltipContent>{reason}</TooltipContent>}
        </Tooltip>
    );
}

/** Dialog mit Pflicht-Begründung; danach Inertia-Redirect zurück, das Banner wird neu berechnet. */
export function AcceptChangeDialog({ target }: { target: Target }) {
    const [open, setOpen] = useState(false);
    // K16: mit Opt-in der API zusätzlich die Gültigkeit für Folgevergleiche und CI wählen
    const carry =
        usePage<{ features?: Partial<Features> }>().props.features
            ?.carryAcceptances === true;
    const form = useForm<{ reason: string; expiry: Expiry }>({
        reason: '',
        expiry: DEFAULT_EXPIRY,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(accept.url(target), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setOpen(false);
            },
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                // Abbrechen verwirft Text und alte Fehler
                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    {t('pages.comparison.accept')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <DialogTitle>
                        {t('pages.comparison.accept_title')}
                    </DialogTitle>
                    <DialogDescription>
                        {carry
                            ? t('pages.acceptances.accept_description')
                            : t('pages.comparison.accept_description')}
                    </DialogDescription>
                    <div className="grid gap-2">
                        <Label htmlFor={`reason-${target.change}`}>
                            {t('pages.comparison.reason')}
                        </Label>
                        <textarea
                            id={`reason-${target.change}`}
                            required
                            minLength={3}
                            maxLength={500}
                            rows={3}
                            value={form.data.reason}
                            onChange={(e) =>
                                form.setData('reason', e.target.value)
                            }
                            aria-invalid={form.errors.reason ? true : undefined}
                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        />
                        <InputError message={form.errors.reason} />
                    </div>
                    {carry && (
                        <div className="grid gap-2">
                            <ExpirySelect
                                id={`expiry-${target.change}`}
                                value={form.data.expiry}
                                onChange={(value) =>
                                    form.setData('expiry', value)
                                }
                            />
                            <InputError message={form.errors.expiry} />
                        </div>
                    )}
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="secondary">
                                {t('common.cancel')}
                            </Button>
                        </DialogClose>
                        <Button type="submit" disabled={form.processing}>
                            {t('pages.comparison.accept')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function UnacceptButton({
    target,
    carried = false,
}: {
    target: Target;
    /** K16: übernommene Akzeptanz – Widerruf wirkt auf alle Vergleiche und CI, daher mit Bestätigung */
    carried?: boolean;
}) {
    const [processing, setProcessing] = useState(false);

    if (carried) {
        return (
            <ConfirmDialog
                title={t('pages.acceptances.revoke_title')}
                description={t('pages.acceptances.unaccept_carried_text')}
                confirmLabel={t('pages.acceptances.unaccept_carried')}
                processing={processing}
                onConfirm={(done) =>
                    router.delete(unaccept.url(target), {
                        preserveScroll: true,
                        onStart: () => setProcessing(true),
                        onFinish: () => {
                            setProcessing(false);
                            done();
                        },
                    })
                }
                trigger={
                    <Button variant="outline" size="sm">
                        {t('pages.acceptances.unaccept_carried')}
                    </Button>
                }
            />
        );
    }

    return (
        <Button
            variant="outline"
            size="sm"
            disabled={processing}
            onClick={() =>
                router.delete(unaccept.url(target), {
                    preserveScroll: true,
                    onStart: () => setProcessing(true),
                    onFinish: () => setProcessing(false),
                })
            }
        >
            {t('pages.comparison.unaccept')}
        </Button>
    );
}
