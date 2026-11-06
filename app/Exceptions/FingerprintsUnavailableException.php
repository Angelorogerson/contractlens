<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Gespeicherte Fingerprints sind veraltet und lassen sich nicht aus der Rohdatei neu erzeugen
 * (Datei fehlt oder wird nicht mehr akzeptiert). Trägt einen verständlichen Text für die Oberfläche.
 */
final class FingerprintsUnavailableException extends \RuntimeException
{
    /**
     * @param  'source_missing'|'source_invalid'  $reason
     */
    public function __construct(
        public readonly string $reason,
        public readonly int $versionId,
        public readonly string $label,
        ?\Throwable $previous = null,
    ) {
        parent::__construct('contractlens.fingerprints.'.$reason, 0, $previous);
    }

    public function messageKey(): string
    {
        return 'contractlens.fingerprints.'.$this->reason;
    }

    public function userMessage(): string
    {
        return (string) __($this->messageKey(), ['label' => $this->label]);
    }
}
