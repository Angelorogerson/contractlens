<?php

declare(strict_types=1);

namespace App\Domain\Spec;

/**
 * Basis aller Fachfehler. Die Meldung ist immer ein Übersetzungsschlüssel, nie ein
 * Ausschnitt aus der Spezifikation (8.1, 11.9): Ausnahmetexte landen in failed_jobs und im Log.
 */
abstract class SpecException extends \RuntimeException
{
    /**
     * @param  array<string, scalar|null>  $params
     */
    public function __construct(private readonly string $messageKey, private readonly array $params = [])
    {
        parent::__construct($messageKey);
    }

    public function getMessageKey(): string
    {
        return $this->messageKey;
    }

    /**
     * @return array<string, scalar|null>
     */
    public function getParams(): array
    {
        return $this->params;
    }
}
